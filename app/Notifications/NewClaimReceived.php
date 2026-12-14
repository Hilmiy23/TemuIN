<?php

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

class NewClaimReceived extends Notification
{
    public function __construct(public Claim $claim) {}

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
        $claim = $this->claim->loadMissing(['claimant', 'item']);

        return [
            'title' => $claim->item->isLost() ? 'Bukti penemuan masuk' : 'Klaim baru masuk',
            'message' => $claim->claimant->name.($claim->item->isLost() ? ' mengirim bukti penemuan ' : ' mengajukan klaim untuk ').'“'.$claim->item->title.'”. Periksa jawabannya.',
            'url' => route('items.show', $claim->item_id).'#klaim-masuk',
            'item_id' => $claim->item_id,
            'claim_id' => $claim->id,
        ];
    }
}
