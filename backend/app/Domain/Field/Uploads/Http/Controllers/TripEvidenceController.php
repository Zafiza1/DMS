<?php

namespace App\Domain\Field\Uploads\Http\Controllers;

use App\Domain\Field\Models\FieldUpload;
use App\Support\Errors\ApiProblem;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TripEvidenceController extends Controller
{
    use AuthorizesRequests;

    /**
     * `GET /trips/{trip}/evidence/{upload}` (SR-47). The role is checked before anything is looked up (a refused role
     * learns nothing about ids); an upload of another trip, or a file missing on disk, is 404. The content type is
     * the one stored after re-encoding, never sniffed, and the file is never served by the web server directly.
     */
    public function show(Request $request, string $trip, string $upload): Response
    {
        $this->authorize('viewAny', FieldUpload::class);

        $row = FieldUpload::query()->where('trip_id', $trip)->whereKey($upload)->first();
        $disk = Storage::disk('local');
        if ($row === null || ! $disk->exists($row->storage_path)) {
            throw ApiProblem::of('NOT_FOUND');
        }

        return $disk->response($row->storage_path, $row->id.'.'.pathinfo($row->storage_path, PATHINFO_EXTENSION), [
            'Content-Type' => $row->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; sandbox",
        ], 'inline');
    }
}
