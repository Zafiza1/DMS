<?php

namespace App\Domain\Fleet\Vehicles\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Enums\VehicleAttachmentKind;
use App\Domain\Fleet\Models\Vehicle;
use App\Domain\Fleet\Models\VehicleAttachment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Files attached to a vehicle (API-SPEC 5.4): STNK/KIR/insurance scans, photos. Private disk, authorised download. */
class VehicleDocumentController extends Controller
{
    use AuthorizesRequests;

    /** 10 MB, in kilobytes for the `max` rule. */
    private const MAX_KB = 10240;

    public function store(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->authorize('update', $vehicle);

        $data = $request->validate([
            'type' => ['required', Rule::enum(VehicleAttachmentKind::class)],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ]);
        $file = $request->file('file');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $path = "vehicles/{$vehicle->id}/".Str::uuid()->toString().'.'.$extension;

        try {
            $attachment = $this->persist($request, $vehicle, $data, $file, $path);
        } catch (\Throwable $e) {
            Storage::disk(VehicleAttachment::DISK)->delete($path); // no orphan file when the transaction fails
            throw $e;
        }

        return response()->json(['data' => $this->present($attachment)], 201);
    }

    private function persist(Request $request, Vehicle $vehicle, array $data, $file, string $path): VehicleAttachment
    {
        return DB::transaction(function () use ($request, $vehicle, $data, $file, $path) {
            $attachment = VehicleAttachment::create([
                'vehicle_id' => $vehicle->id, 'kind' => $data['type'], 'file_path' => $path, 'mime' => $file->getMimeType(),
                'size_bytes' => $file->getSize(), 'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''), 'uploaded_by' => $request->user()->id,
            ]);
            AuditLogger::record('vehicle.document_attached', $vehicle, null, ['attachment_id' => $attachment->id, 'kind' => $data['type'], 'name' => $attachment->original_name]);
            // File last: a failed write rolls the row back; a failed commit removes the file below.
            Storage::disk(VehicleAttachment::DISK)->putFileAs(dirname($path), $file, basename($path));

            return $attachment;
        });
    }

    public function download(Vehicle $vehicle, string $attachmentId): StreamedResponse
    {
        $this->authorize('view', $vehicle);
        $attachment = $this->find($vehicle, $attachmentId);
        abort_unless(Storage::disk(VehicleAttachment::DISK)->exists($attachment->file_path), 404);

        return Storage::disk(VehicleAttachment::DISK)->download($attachment->file_path, $attachment->original_name);
    }

    public function destroy(Vehicle $vehicle, string $attachmentId): JsonResponse
    {
        $this->authorize('update', $vehicle);
        $attachment = $this->find($vehicle, $attachmentId);

        DB::transaction(function () use ($vehicle, $attachment) {
            $attachment->delete(); // the model event removes the file from the private disk
            AuditLogger::record('vehicle.document_removed', $vehicle, ['attachment_id' => $attachment->id, 'kind' => $attachment->kind->value, 'name' => $attachment->original_name], null);
        });

        return response()->json(null, 204);
    }

    private function find(Vehicle $vehicle, string $attachmentId): VehicleAttachment
    {
        abort_unless(Str::isUuid($attachmentId), 404);

        return VehicleAttachment::query()->where('vehicle_id', $vehicle->id)->whereKey($attachmentId)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function present(VehicleAttachment $a): array
    {
        return ['id' => $a->id, 'vehicleId' => $a->vehicle_id, 'type' => $a->kind->value, 'name' => $a->original_name, 'mime' => $a->mime, 'sizeBytes' => $a->size_bytes];
    }
}
