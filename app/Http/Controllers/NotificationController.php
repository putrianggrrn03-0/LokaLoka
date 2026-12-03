<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;

class NotificationController extends Controller
{
    public function index()
    {
        return view('notifications.index', [
            'items' => AppNotification::where('user_id', auth()->id())->latest()->paginate(15),
            'unread' => AppNotification::where('user_id', auth()->id())->whereNull('read_at')->count(),
        ]);
    }

    /** Tandai dibaca lalu arahkan ke halaman terkait. */
    public function open(AppNotification $notification)
    {
        abort_unless($notification->user_id === auth()->id(), 404);

        $notification->update(['read_at' => $notification->read_at ?? now()]);

        $url = (string) $notification->url;
        $safe = str_starts_with($url, '/') && ! str_starts_with($url, '//');

        return redirect($safe ? $url : route('notifications.index'));
    }

    public function readAll()
    {
        AppNotification::where('user_id', auth()->id())->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai dibaca.');
    }
}
