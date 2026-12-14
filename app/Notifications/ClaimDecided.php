<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

class ClaimDecided extends Notification
{
    public function __construct(public Claim $claim, public bool $approved) {}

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
        $claim = $this->claim->loadMissing('item');

        $type = $claim->item->isLost() ? 'Penemuan' : 'Klaim';

        return [
            'title' => $type.($this->approved ? ' disetujui' : ' ditolak'),
            'message' => $this->approved
                ? 'Buka laporan “'.$claim->item->title.'” untuk mengatur serah terima lewat WhatsApp.'
                : 'Pengajuan Anda untuk “'.$claim->item->title.'” ditolak. Lihat keputusan di laporan.',
            'url' => route('items.show', $claim->item_id).'#klaim',
            'item_id' => $claim->item_id,
            'claim_id' => $claim->id,
            'approved' => $this->approved,
        ];
    }
}
