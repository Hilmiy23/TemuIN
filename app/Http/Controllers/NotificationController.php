<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Notifications\ClaimDecided;
use App\Notifications\NewClaimReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(20),
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $notification->markAsRead();

        $itemId = $notification->data['item_id'] ?? null;
        if ($itemId && (! ($item = Item::find($itemId)) || $request->user()->cannot('view', $item))) {
            $tab = match ($notification->type) {
                ClaimDecided::class => 'klaim',
                NewClaimReceived::class => 'masuk',
                default => 'laporan',
            };

            return redirect()->route('dashboard', ['tab' => $tab])->with('status', 'Laporan ini sudah tidak tersedia.');
        }

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
