<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Notifications\Notification;

class ItemModerated extends Notification
{
    public function __construct(public Item $item, public bool $restored) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->restored ? 'Laporan dipulihkan' : 'Laporan diturunkan',
            'message' => $this->restored
                ? 'Admin sudah memulihkan laporan “'.$this->item->title.'”. Lihat statusnya di Laporan saya.'
                : 'Admin menurunkan laporan “'.$this->item->title.'”. Lihat alasannya di Laporan saya.',
            'url' => route('dashboard', ['tab' => 'laporan']),
            'item_id' => $this->item->id,
            'restored' => $this->restored,
        ];
    }
}
