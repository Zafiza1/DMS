<?php

namespace App\Domain\Planning\Http\Controllers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Planning\Models\TripLoadingDocument;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Files of the loading step of a trip. Private disk, authorised download. */
class LoadingDocumentController extends Controller
{
    use AuthorizesRequests;

    /** 10 MB, in kilobytes for the `max` rule. */
    private const MAX_KB = 10240;

    private const MAX_PER_TRIP = 10;

    public function store(Request $request, DistributionPlan $plan, string $tripCode): JsonResponse
    {
        $this->authorize('attachLoading', $plan);
        abort_unless($plan->trips()->where('code', $tripCode)->exists(), 404);
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB]]);
        $file = $request->file('file');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $path = "loading/{$plan->id}/".Str::uuid()->toString().'.'.$extension;

        try {
            $document = DB::transaction(function () use ($request, $plan, $tripCode, $file, $path) {
                DistributionPlan::query()->whereKey($plan->id)->lockForUpdate()->first(); // one upload at a time, so the limit holds
                $count = TripLoadingDocument::query()->where('plan_id', $plan->id)->where('trip_code', $tripCode)->count();
                abort_if($count >= self::MAX_PER_TRIP, 422, 'Maksimal '.self::MAX_PER_TRIP.' dokumen loading per trip.');
                $document = TripLoadingDocument::create([
                    'plan_id' => $plan->id, 'trip_code' => $tripCode, 'file_path' => $path, 'mime' => $file->getMimeType(), 'size_bytes' => $file->getSize(),
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''), 'uploaded_by' => $request->user()->id,
                ]);
                AuditLogger::record('plan.loading_document_attached', $plan, null, ['document_id' => $document->id, 'trip' => $tripCode, 'name' => $document->original_name]);
                // File last: a failed write rolls the row back; a failed commit removes the file below.
                Storage::disk(TripLoadingDocument::DISK)->putFileAs(dirname($path), $file, basename($path));

                return $document;
            });
        } catch (\Throwable $e) {
            Storage::disk(TripLoadingDocument::DISK)->delete($path);
            throw $e;
        }

        return response()->json(['data' => $document->present()], 201);
    }

    public function download(DistributionPlan $plan, string $documentId): StreamedResponse
    {
        $this->authorize('view', $plan);
        $document = $this->find($plan, $documentId);
        abort_unless(Storage::disk(TripLoadingDocument::DISK)->exists($document->file_path), 404);

        return Storage::disk(TripLoadingDocument::DISK)->download($document->file_path, $document->original_name);
    }

    public function destroy(DistributionPlan $plan, string $documentId): JsonResponse
    {
        $this->authorize('attachLoading', $plan);
        $document = $this->find($plan, $documentId);
        DB::transaction(function () use ($plan, $document) {
            $document->delete(); // the model event removes the file
            AuditLogger::record('plan.loading_document_removed', $plan, ['document_id' => $document->id, 'trip' => $document->trip_code, 'name' => $document->original_name], null);
        });

        return response()->json(null, 204);
    }

    private function find(DistributionPlan $plan, string $documentId): TripLoadingDocument
    {
        return TripLoadingDocument::query()->where('plan_id', $plan->id)->whereKey($documentId)->firstOrFail();
    }
}
