<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * GET /api/notifications - push delivery history for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::where('user_id', $request->user()->id)
            ->where('channel', Notification::CHANNEL_PUSH)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (Notification $n) => [
                'id' => $n->id,
                'title' => $n->title,
                'body' => $n->body,
                'metadata' => $n->metadata,
                'status' => $n->status,
                'sent_at' => $n->sent_at?->toISOString(),
                'created_at' => $n->created_at->toISOString(),
            ]);

        return response()->json(['notifications' => $notifications]);
    }
}
