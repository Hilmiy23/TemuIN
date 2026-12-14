<?php

namespace App\Models;

use Database\Factories\ItemReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'reporter_id', 'reason', 'details', 'status', 'reviewed_by', 'reviewed_at'])]
class ItemReport extends Model
{
    /** @use HasFactory<ItemReportFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'spam' => 'Spam',
            'fraud' => 'Penipuan',
            'inappropriate' => 'Konten tidak pantas',
            default => 'Lainnya',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'reviewed' => 'Ditinjau',
            'dismissed' => 'Diabaikan',
            default => 'Menunggu',
        };
    }
}
