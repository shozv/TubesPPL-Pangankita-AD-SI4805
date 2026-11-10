<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * PBI-03 — notifikasi peringatan kedaluwarsa.
 */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse|View
    {
        $userId = $request->user()->id;
        $unreadCount = Notification::where('user_id', $userId)->where('is_read', false)->count();

        if ($request->wantsJson()) {
            $notifications = Notification::query()
                ->where('user_id', $userId)
                ->orderBy('is_read')
                ->latest()
                ->limit(50)
                ->get(['id', 'batch_id', 'type', 'title', 'body', 'is_read', 'created_at']);

            return response()->json([
                'unread' => $unreadCount,
                'notifications' => $notifications,
            ]);
        }

        $tab = $request->query('tab', 'kritis');

        $query = Notification::query()
            ->where('user_id', $userId)
            ->with(['batch.product']);

        if ($tab === 'kritis') {
            $query->where('is_read', false);
        } elseif ($tab === 'riwayat') {
            $query->where('is_read', true);
        }

        $notifications = $query->latest()->paginate(20)->withQueryString();

        $kritisCount = Notification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
        $semuaCount = Notification::where('user_id', $userId)->count();
        $riwayatCount = Notification::where('user_id', $userId)->where('is_read', true)->count();

        return view('merchant.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'kritisCount' => $kritisCount,
            'semuaCount' => $semuaCount,
            'riwayatCount' => $riwayatCount,
            'tab' => $tab,
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        $this->ensureOwnedBy($request, $notification);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        if ($request->wantsJson()) {
            return response()->json(['id' => $notification->id, 'is_read' => true]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $affected = Notification::where('user_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if ($request->wantsJson()) {
            return response()->json(['marked' => $affected]);
        }

        return back();
    }

    private function ensureOwnedBy(Request $request, Notification $notification): void
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
    }
}
