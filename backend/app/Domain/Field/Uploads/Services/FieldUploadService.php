<?php

namespace App\Domain\Field\Uploads\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Field\Models\FieldUpload;
use App\Domain\Planning\Models\Trip;
use App\Domain\Planning\Models\TripStop;
use App\Models\User;
use App\Support\Errors\ApiProblem;
use App\Support\Errors\ErrorCatalogue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos and signatures from the field app (API-SPEC 5.10 `POST /field/uploads`, SR-47, ADR-0006 D7).
 *
 * The type comes from the bytes (finfo and the image header must agree), never from the client's name or declared
 * type. The header is read first: an image above 25 megapixels, or one whose decode would not fit the PHP memory
 * budget, is refused before anything is decoded (T-056 QA F2). Accepted images are decoded and re-encoded, which drops
 * EXIF, GPS and any payload appended after the image data. Files live on the private disk under random names.
 */
class FieldUploadService
{
    public const PHOTO_MAX_BYTES = 5 * 1024 * 1024;

    public const SIGNATURE_MAX_BYTES = 200 * 1024;

    public const SIGNATURE_MAX_WIDTH = 600;

    public const SIGNATURE_MAX_HEIGHT = 300;

    public const MAX_PHOTOS_PER_STOP = 6;

    public const MAX_SIGNATURES_PER_STOP = 1;

    /** Header pixel budget (about 25 megapixels). */
    public const MAX_PIXELS = 25_000_000;

    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Text that has no place inside a photo: an image that also carries markup or script is a polyglot and is refused. */
    private const POLYGLOT_MARKERS = ['<?php', '<?=', '<script', '<html', '<!doctype html', '<svg'];

    /**
     * @param  array{client_upload_id: string, trip_id: string, stop_id: string, kind: string, captured_at?: ?string}  $data
     * @return array{upload: FieldUpload, created: bool}
     */
    public function store(User $user, array $data, UploadedFile $file): array
    {
        $clientUploadId = strtolower($data['client_upload_id']);
        $kind = $data['kind'];
        $limit = $kind === FieldUpload::KIND_SIGNATURE ? self::SIGNATURE_MAX_BYTES : self::PHOTO_MAX_BYTES;

        $trip = $this->assignedTrip($user, $data['trip_id']);
        $stop = $trip === null ? null : TripStop::query()->where('trip_id', $trip->id)->whereKey($data['stop_id'])->first();
        if ($trip === null || $stop === null) {
            // Not assigned, not existing and "another trip's stop" look the same (SECURITY-PLAN `trip:field-read`).
            throw ApiProblem::of('NOT_FOUND');
        }

        // Idempotent replay: the same id returns the stored upload and never reads the file again.
        $existing = $this->existing($user, $clientUploadId);
        if ($existing !== null) {
            return ['upload' => $existing, 'created' => false];
        }

        if (! $file->isValid()) {
            throw in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? $this->tooLarge($limit)
                : ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
        }
        if ($file->getSize() > $limit) {
            throw $this->tooLarge($limit);
        }

        $bytes = (string) file_get_contents($file->getRealPath());
        [$bytes, $mime, $width, $height] = $this->inspect($bytes, $kind);

        $disk = Storage::disk('local');
        $path = "field/{$trip->id}/".Str::uuid().'.'.self::TYPES[$mime];

        try {
            $upload = DB::transaction(function () use ($user, $data, $clientUploadId, $kind, $trip, $stop, $bytes, $mime, $width, $height, $path, $disk) {
                // The stop row serialises the limit check (PostgreSQL; SQLite has a single writer).
                TripStop::query()->whereKey($stop->id)->lockForUpdate()->first();
                $existing = $this->existing($user, $clientUploadId);
                if ($existing !== null) {
                    return $existing;
                }
                $taken = FieldUpload::query()->where('stop_id', $stop->id)->where('kind', $kind)->count();
                $max = $kind === FieldUpload::KIND_SIGNATURE ? self::MAX_SIGNATURES_PER_STOP : self::MAX_PHOTOS_PER_STOP;
                if ($taken >= $max) {
                    throw ApiProblem::of('UPLOAD_LIMIT_REACHED', details: [['field' => 'stop_id', 'issue' => 'UPLOAD_LIMIT_REACHED', 'message' => ErrorCatalogue::message('UPLOAD_LIMIT_REACHED')]]);
                }

                $disk->put($path, $bytes);
                $upload = new FieldUpload([
                    'client_upload_id' => $clientUploadId,
                    'trip_id' => $trip->id,
                    'stop_id' => $stop->id,
                    'kind' => $kind,
                    'captured_at' => isset($data['captured_at']) ? Carbon::parse($data['captured_at']) : null,
                ]);
                // Owner, storage path and file facts are never mass-assignable (set after inspection only).
                $upload->user_id = $user->id;
                $upload->storage_path = $path;
                $upload->mime = $mime;
                $upload->size_bytes = strlen($bytes);
                $upload->width = $width;
                $upload->height = $height;
                $upload->sha256 = hash('sha256', $bytes);
                $upload->received_at = now();
                $upload->save();

                AuditLogger::record('field.upload_received', $upload, null, ['trip_id' => $trip->id, 'stop_id' => $stop->id, 'kind' => $kind, 'size' => strlen($bytes)]);

                return $upload;
            });
        } catch (\Throwable $e) {
            $disk->delete($path); // nothing is left behind when the row was not stored
            if ($e instanceof UniqueConstraintViolationException && ($existing = $this->existing($user, $clientUploadId)) !== null) {
                return ['upload' => $existing, 'created' => false];
            }
            throw $e;
        }

        if ($upload->wasRecentlyCreated === false) {
            $disk->delete($path); // lost the race to a concurrent request with the same id

            return ['upload' => $upload, 'created' => false];
        }

        return ['upload' => $upload, 'created' => true];
    }

    /** Assigned through `trips.driver_id` or `trip_crew` (SECURITY-PLAN 5.1 `trip:field-read`). */
    private function assignedTrip(User $user, string $tripId): ?Trip
    {
        return Trip::query()->whereKey($tripId)->where(function ($q) use ($user) {
            $q->where('driver_id', $user->id)->orWhereHas('crew.member', fn ($m) => $m->where('user_id', $user->id));
        })->first();
    }

    private function existing(User $user, string $clientUploadId): ?FieldUpload
    {
        return FieldUpload::query()->where('user_id', $user->id)->where('client_upload_id', $clientUploadId)->first();
    }

    /**
     * @return array{0: string, 1: string, 2: int, 3: int} re-encoded bytes, mime, width, height
     */
    private function inspect(string $bytes, string $kind): array
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        if (! isset(self::TYPES[$mime])) {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
        }
        if ($kind === FieldUpload::KIND_SIGNATURE && $mime !== 'image/png') {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
        }
        $lower = strtolower($bytes);
        foreach (self::POLYGLOT_MARKERS as $marker) {
            if (str_contains($lower, $marker)) {
                throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
            }
        }

        // Header only; nothing is decoded until the size is known to be safe.
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ($info['mime'] ?? '') !== $mime || $info[0] < 1 || $info[1] < 1) {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
        }
        [$width, $height] = [$info[0], $info[1]];
        if ($width * $height > self::MAX_PIXELS || ! $this->fitsMemory($width * $height)) {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED', status: 422, details: [[
                'field' => 'file', 'issue' => 'IMAGE_TOO_LARGE', 'message' => ErrorCatalogue::message('UPLOAD_TYPE_NOT_ALLOWED'),
            ]]);
        }
        if ($kind === FieldUpload::KIND_SIGNATURE && ($width > self::SIGNATURE_MAX_WIDTH || $height > self::SIGNATURE_MAX_HEIGHT)) {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED', status: 422, details: [[
                'field' => 'file', 'issue' => 'SIGNATURE_TOO_LARGE', 'message' => ErrorCatalogue::message('UPLOAD_TYPE_NOT_ALLOWED'),
            ]]);
        }

        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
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
            throw ApiProblem::of('UPLOAD_TYPE_NOT_ALLOWED');
        }

        return [$out, $mime, $width, $height];
    }

    private function tooLarge(int $limitBytes): ApiProblem
    {
        return ApiProblem::of('UPLOAD_TOO_LARGE', ['n' => $limitBytes >= 1048576 ? intdiv($limitBytes, 1048576) : round($limitBytes / 1048576, 1)]);
    }

    /** The decode must fit the PHP memory budget; a fatal error would be a 500 without the envelope. */
    private function fitsMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));
        if ($limit <= 0) {
            return true; // -1: unlimited
        }

        return $pixels * 6 + memory_get_usage() < $limit;
    }
}
