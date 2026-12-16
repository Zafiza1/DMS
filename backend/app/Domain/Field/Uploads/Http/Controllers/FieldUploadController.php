<?php

namespace App\Domain\Field\Uploads\Http\Controllers;

use App\Domain\Field\Models\FieldUpload;
use App\Domain\Field\Uploads\Services\FieldUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class FieldUploadController extends Controller
{
    public function __construct(private readonly FieldUploadService $uploads) {}

    /**
     * `POST /field/uploads` (API-SPEC 5.10). The file's size and type are judged by the service (413 / 415 / 422 with the
     * UPLOAD_* codes), so the framework's own `file`/`image`/`max` rules are not used on it.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'client_upload_id' => ['required', 'uuid'],
            'trip_id' => ['required', 'uuid'],
            'stop_id' => ['required', 'uuid'],
            'kind' => ['required', 'in:'.FieldUpload::KIND_PHOTO.','.FieldUpload::KIND_SIGNATURE],
            'captured_at' => ['nullable', 'date'],
            'file' => ['required', 'file'],
        ]);

        ['upload' => $upload, 'created' => $created] = $this->uploads->store($request->user(), $data, $request->file('file'));

        return response()->json(['uploadId' => $upload->id, 'size' => $upload->size_bytes], $created ? 201 : 200);
    }
}
