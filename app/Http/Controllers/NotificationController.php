<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class NotificationController extends Controller
{
    /**
     * Halaman daftar notifikasi terpaginasi + ringkasan unread.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $query = $user->appNotifications()
            ->orderByDesc('created_at');

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(15)->withQueryString();
        $unreadCount = $user->appNotifications()->whereNull('read_at')->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'filter' => $filter,
        ]);
    }

    /**
     * Tandai 1 notifikasi sebagai sudah dibaca (support redirect & JSON).
     * Policy AC-12.1: User lain ditolak 403.
     */
    public function markRead(Request $request, Notification $notification): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $notification);

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        /** @var User $user */
        $user = $request->user();
        $unreadCount = $user->appNotifications()->whereNull('read_at')->count();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $notification->id,
                'read_at' => $notification->read_at?->toIso8601String(),
                'unread_count' => $unreadCount,
            ]);
        }

        $targetUrl = is_array($notification->data) ? ($notification->data['url'] ?? null) : null;
        if (
            $request->boolean('follow')
            && is_string($targetUrl)
            && str_starts_with($targetUrl, '/')
            && ! str_starts_with($targetUrl, '//')
            && ! str_starts_with($targetUrl, '/\\')
        ) {
            return redirect($targetUrl);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    /**
     * Tandai seluruh notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
