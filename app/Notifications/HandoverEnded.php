<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

class HandoverEnded extends Notification
{
    public function __construct(public Claim $claim) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $item = $this->claim->item;
        $cancelled = $this->claim->status === 'cancelled';
        $anchor = $notifiable->id === $item->user_id ? '#pengajuan-'.$this->claim->id : '#klaim';

        return [
            'title' => $cancelled ? 'Serah terima dibatalkan' : 'Barang sudah diterima',
            'message' => $cancelled
                ? 'Laporan “'.$item->title.'” kembali terbuka. Lihat alasan pembatalan di laporan.'
                : 'Pemilik sudah menerima “'.$item->title.'”. Laporan selesai.',
            'url' => route('items.show', $item).$anchor,
            'item_id' => $item->id,
            'claim_id' => $this->claim->id,
        ];
    }
}
