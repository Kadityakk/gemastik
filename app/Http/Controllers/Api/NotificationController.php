<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Notifikasi in-app milik user (status laporan, reminder SLA, chat).
     *
     * GET /api/notifications
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'unread' => ['nullable', 'boolean'],
        ]);

        $query = ($validated['unread'] ?? false)
            ? $request->user()->unreadNotifications()
            : $request->user()->notifications();

        return response()->json([
            'data' => $query->paginate(20),
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * PATCH /api/notifications/read
     */
    public function markAsRead(Request $request)
    {
        $validated = $request->validate([
            'id' => ['nullable', 'uuid'],
        ]);

        if ($id = $validated['id'] ?? null) {
            $request->user()->unreadNotifications()->where('id', $id)->update(['read_at' => now()]);
        } else {
            $request->user()->unreadNotifications->markAsRead();
        }

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }
}
