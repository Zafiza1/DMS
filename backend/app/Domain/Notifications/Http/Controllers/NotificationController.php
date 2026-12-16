<?php

namespace App\Domain\Notifications\Http\Controllers;

use App\Domain\Notifications\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/** The caller's own in-app notifications (T-010). Every query is scoped to the token's user; there is no way to read another's. */
class NotificationController extends Controller
{
    /** `GET /notifications?unread=1&per_page=20`, newest first, paginated; `meta.unreadCount` is the badge number. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(['unread' => ['sometimes', 'boolean'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $user = $request->user();
        $query = $request->boolean('unread') ? $user->unreadNotifications() : $user->notifications();

        return NotificationResource::collection($query->orderByDesc('created_at')->orderByDesc('id')->paginate((int) $request->input('per_page', 20)))
            ->additional(['meta' => ['unreadCount' => $user->unreadNotifications()->count()]]);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => ['unreadCount' => $request->user()->unreadNotifications()->count()]]);
    }

    public function read(Request $request, string $notification): JsonResponse
    {
        $row = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $row->markAsRead();

        return response()->json(['data' => (new NotificationResource($row))->resolve()]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $updated = $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['data' => ['updated' => $updated, 'unreadCount' => 0]]);
    }
}
