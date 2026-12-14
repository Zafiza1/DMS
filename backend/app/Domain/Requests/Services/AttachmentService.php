<?php

namespace App\Domain\Requests\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Requests\Exceptions\RequestProblem;
use App\Domain\Requests\Models\DistributionRequest;
use App\Domain\Requests\Models\RequestAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Attachments of a request (API-SPEC 5.1): PDF, JPEG, PNG or WebP by content (magic bytes, never the client's
 * name or declared type), 10 MB, 5 per request. Images are decoded and re-encoded so embedded payloads and metadata
 * (EXIF, GPS) are dropped; a PDF is stored as uploaded and always served as a download.
 */
class AttachmentService
{
    public const MAX_BYTES = 10 * 1024 * 1024;

    public const MAX_PER_REQUEST = 5;

    /** Decoded pixel budget: refuses decompression bombs before the image is decoded. */
    private const MAX_PIXELS = 16_000_000;

    private const TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly IntakeService $intake) {}

    public function store(DistributionRequest $request, UploadedFile $file, string $purpose, User $user): RequestAttachment
    {
        if (! $file->isValid()) {
            throw in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? RequestProblem::attachmentTooLarge((int) (self::MAX_BYTES / 1048576))
                : RequestProblem::attachmentTypeNotAllowed();
        }
        if ($file->getSize() > self::MAX_BYTES) {
            throw RequestProblem::attachmentTooLarge((int) (self::MAX_BYTES / 1048576));
        }
        $bytes = (string) file_get_contents($file->getRealPath());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        if (! isset(self::TYPES[$mime]) || ($mime === 'application/pdf' && ! str_starts_with($bytes, '%PDF-'))) {
            throw RequestProblem::attachmentTypeNotAllowed();
        }
        if ($mime === 'application/pdf' && preg_match('/<\s*(html|script|svg|!doctype\s+html)\b/i', substr($bytes, 0, 8192)) === 1) {
            // A PDF that is also markup is refused; on top of that every download is forced and `nosniff`.
            throw RequestProblem::attachmentTypeNotAllowed();
        }
        if ($mime !== 'application/pdf') {
            $bytes = $this->reencode($bytes, $mime);
        }

        return DB::transaction(function () use ($request, $file, $purpose, $user, $bytes, $mime) {
            $locked = DistributionRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->intake->assertEditable($locked);
            $previousStamp = $locked->updated_at->copy();
            if ($locked->attachments()->count() >= self::MAX_PER_REQUEST) {
                throw RequestProblem::attachmentLimitReached(self::MAX_PER_REQUEST);
            }

            $path = "requests/{$locked->id}/".Str::uuid().'.'.self::TYPES[$mime];
            Storage::disk('local')->put($path, $bytes);

            $attachment = $locked->attachments()->create([
                'file_path' => $path,
                'mime' => $mime,
                'size_bytes' => strlen($bytes),
                'original_name' => $this->safeName($file->getClientOriginalName(), self::TYPES[$mime]),
                'uploaded_by' => $user->id,
                'purpose' => $purpose,
            ]);
            $this->intake->bump($locked, $previousStamp, $user);
            AuditLogger::record('request.attachment_added', $locked, null, ['attachment_id' => $attachment->id, 'purpose' => $purpose, 'mime' => $mime]);

            return $attachment;
        });
    }

    private function reencode(string $bytes, string $mime): string
    {
        $info = @getimagesizefromstring($bytes);
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw RequestProblem::attachmentTypeNotAllowed();
        }
        // Header only, before anything is decoded: GD holds 4 bytes per pixel plus the encoder's copy.
        if ($info[0] * $info[1] > self::MAX_PIXELS || ! $this->fitsMemory($info[0] * $info[1])) {
            throw RequestProblem::attachmentTooLarge((int) (self::MAX_BYTES / 1048576));
        }
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw RequestProblem::attachmentTypeNotAllowed();
        }

        ob_start();
        try {
            $ok = match ($mime) {
                'image/jpeg' => imagejpeg($image, null, 88),
                'image/png' => imagesavealpha($image, true) && imagepng($image),
                'image/webp' => imagewebp($image, null, 88),
            };
            $out = (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || $out === '') {
            throw RequestProblem::attachmentTypeNotAllowed();
        }

        return $out;
    }

    /** The decode must fit the PHP memory budget (T-056 QA F2); a fatal error would be a 500 without the envelope. */
    private function fitsMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit <= 0) {
            return true; // -1: unlimited
        }

        return $pixels * 6 + memory_get_usage() < $limit;
    }

    /** The client's file name is display text only: no path, no control characters, our extension. */
    private function safeName(string $clientName, string $extension): string
    {
        $base = pathinfo(strtr($clientName, [chr(92) => '/']), PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[\x00-\x1F\x7F\/:*?"<>|\p{Cc}\p{Cf}\x{2028}\x{2029}]+/u', '_', $base));
        $base = $base === '' ? 'lampiran' : mb_substr($base, 0, 120);

        return "{$base}.{$extension}";
    }
}
