<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, UserNotification $notification): RedirectResponse|JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->id, 403);

        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => UserNotification::where('user_id', $request->user()->id)->unread()->count(),
            ]);
        }

        return back()->with('success', 'Đã đánh dấu thông báo là đã đọc.');
    }

    public function markAllAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $updated = UserNotification::where('user_id', $request->user()->id)
            ->unread()
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'updated' => $updated,
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', $updated > 0 ? 'Đã đánh dấu tất cả thông báo là đã đọc.' : 'Tất cả thông báo đã được đọc trước đó.');
    }
}
