<?php

namespace App\Models;

use Database\Factories\ClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'item_id',
    'claimant_id',
    'answer',
    'proof_photo_path',
    'status',
    'decision_note',
    'decided_at',
    'cancellation_reason',
    'cancelled_at',
])]
class Claim extends Model
{
    /** @use HasFactory<ClaimFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'cancelled' => 'Dibatalkan',
            default => 'Menunggu',
        };
    }

    public function proofPhotoUrl(): ?string
    {
        if (blank($this->proof_photo_path)) {
            return null;
        }

        return route('claims.proof', $this);
    }

    public function handoverActive(): bool
    {
        return $this->isApproved() && $this->item->awaitingHandover() && ! $this->item->is_taken_down;
    }

    /**
     * @return array{name: string, whatsapp: string, wa_url: ?string}|null
     */
    public function contactFor(User $viewer): ?array
    {
        if (! $this->handoverActive() || blank($viewer->whatsapp)) {
            return null;
        }

        $item = $this->item;

        if ($item->user_id === $viewer->id) {
            $person = $this->claimant;
        } elseif ($this->claimant_id === $viewer->id) {
            $person = $item->user;
        } else {
            return null;
        }

        if (! $person || blank($person->whatsapp)) {
            return null;
        }

        return [
            'name' => $person->name,
            'whatsapp' => $person->whatsapp,
            'wa_url' => $person->whatsappLink(),
        ];
    }
}
