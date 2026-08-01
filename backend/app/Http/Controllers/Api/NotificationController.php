<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Kotak masuk pemberitahuan pengguna.
 *
 * Seluruh aksi di sini selalu dibatasi pada pemberitahuan milik pengguna
 * yang sedang masuk, sehingga tidak diperlukan policy tersendiri.
 */
class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $notifications = $request->user()
            ->notifications()
            ->when($request->boolean('unread'), fn ($query) => $query->whereNull('read_at'))
            ->paginate(perPage: $request->integer('per_page', 15), page: $request->integer('page', 1));

        return NotificationResource::collection($notifications)
            ->additional(['meta' => ['unread_total' => $request->user()->unreadNotifications()->count()]]);
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return response()->json(['message' => 'Pemberitahuan ditandai telah dibaca.']);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['message' => 'Seluruh pemberitahuan ditandai telah dibaca.']);
    }
}
