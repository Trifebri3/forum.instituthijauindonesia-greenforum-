<?php

namespace App\Http\Controllers;

use App\Models\ForumNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifs = ForumNotification::where('user_id', auth()->id())
            ->with(['actor', 'discussion'])
            ->latest()
            ->take(25)
            ->get();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'unread_count' => auth()->user()->unreadNotificationsCount(),
                'notifications' => $notifs->map(fn ($n) => [
                    'id' => $n->id,
                    'actor_name' => $n->actor?->name ?? 'Pengguna',
                    'message' => $n->formatted_message,
                    'url' => $n->discussion ? route('forum.public.show', $n->discussion->slug) : route('forum.index'),
                    'is_read' => !is_null($n->read_at),
                    'created_at' => $n->created_at?->diffForHumans(),
                ]),
            ]);
        }

        return view('notifications.index', compact('notifs'));
    }

    public function unreadCount(Request $request)
    {
        if (!$request->expectsJson() && !$request->ajax()) {
            return redirect()->route(auth()->check() ? 'forum.index' : 'login');
        }

        return response()->json([
            'unread_count' => auth()->check() ? auth()->user()->unreadNotificationsCount() : 0,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function markAllAsRead()
    {
        ForumNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai telah dibaca.');
    }
}
