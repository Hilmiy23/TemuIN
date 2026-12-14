<?php

namespace App\Models;

use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'category_id',
    'location_id',
    'type',
    'title',
    'specific_location',
    'incident_date',
    'description',
    'photo_path',
    'verification_question',
    'status',
    'is_taken_down',
    'takedown_reason',
    'resolved_at',
])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'incident_date' => 'date',
            'resolved_at' => 'datetime',
            'is_taken_down' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Item $item): void {
            if (blank($item->ticket_code)) {
                $item->forceFill([
                    'ticket_code' => 'TMN-'.str_pad((string) $item->getKey(), 3, '0', STR_PAD_LEFT),
                ])->saveQuietly();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function approvedClaim(): HasOne
    {
        return $this->hasOne(Claim::class)->where('status', 'approved');
    }

    public function pendingClaims(): HasMany
    {
        return $this->hasMany(Claim::class)->where('status', 'pending');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ItemReport::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_taken_down', false);
    }

    public function scopeType(Builder $query, ?string $type): Builder
    {
        return $query->when($type, fn (Builder $builder): Builder => $builder->where('type', $type));
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $query->when($status, fn (Builder $builder): Builder => $builder->where('status', $status));
    }

    public function scopeCategory(Builder $query, ?int $categoryId): Builder
    {
        return $query->when($categoryId, fn (Builder $builder): Builder => $builder->where('category_id', $categoryId));
    }

    public function scopeLocation(Builder $query, ?int $locationId): Builder
    {
        return $query->when($locationId, fn (Builder $builder): Builder => $builder->where('location_id', $locationId));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $term = preg_replace('/\b(?:perpus|perpustakaan) feb\b/u', 'g7', Str::lower(Str::squish($term)));
        $words = preg_split('/[^\pL\pN.-]+/u', $term, 10, PREG_SPLIT_NO_EMPTY);
        $words = array_filter(array_unique(array_map(fn ($word) => trim($word, '.-'), $words)),
            fn ($word) => $word !== '' && $word !== 'di');
        if (! $words) {
            return $query->whereIn('id', []);
        }

        $codes = Location::whereIn('code', array_map(Str::upper(...), $words))->pluck('id', 'code');
        foreach ($words as $word) {
            $code = Str::upper($word);
            if ($codes->has($code) || preg_match('/^[A-Z]\d{1,2}$/', $code)) {
                // A1 must never match A10, even when A1 is no longer in the list.
                $query->where('location_id', $codes->get($code));

                continue;
            }

            $query->where(function (Builder $match) use ($word): void {
                $alias = match ($word) {
                    'gsg' => 'GEMA',
                    'parkiran' => 'PARKIR-KT',
                    'kantin', 'foodcourt' => 'F5',
                    default => null,
                };
                $match->whereLike('title', "%{$word}%")
                    ->orWhereLike('description', "%{$word}%")
                    ->orWhereLike('specific_location', "%{$word}%")
                    ->orWhereHas('location', fn (Builder $location) => $location->whereLike('name', "%{$word}%")
                        ->when($alias, fn (Builder $place) => $place->orWhere('code', $alias)))
                    ->orWhereHas('category', fn (Builder $category) => $category->whereLike('name', "%{$word}%"));
                if ($word === 'ktm') {
                    $match->orWhereLike('title', '%kartu mahasiswa%');
                }
            });
        }

        return $query;
    }

    public function scopeSort(Builder $query, ?string $sort): Builder
    {
        return $sort === 'oldest'
            ? $query->oldest('created_at')->oldest('id')
            : $query->latest('created_at')->latest('id');
    }

    public function scopeSimilarTo(Builder $query, Item $item): Builder
    {
        return $query
            ->visible()
            ->whereKeyNot($item->getKey())
            ->where('type', '!=', $item->type)
            ->where('status', 'open')
            ->where(function (Builder $builder) use ($item): void {
                $builder->where('category_id', $item->category_id)
                    ->orWhere('location_id', $item->location_id);
            });
    }

    public function isLost(): bool
    {
        return $this->type === 'lost';
    }

    public function isFound(): bool
    {
        return $this->type === 'found';
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['open', 'in_verification'], true);
    }

    public function canReceiveClaims(): bool
    {
        return $this->isOpen() && ! $this->is_taken_down;
    }

    public function awaitingHandover(): bool
    {
        return $this->status === 'awaiting_handover';
    }

    public function typeLabel(): string
    {
        return $this->isLost() ? 'Hilang' : 'Ditemukan';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'in_verification' => 'Verifikasi',
            'awaiting_handover' => 'Menunggu serah terima',
            'resolved' => 'Selesai',
            'closed' => 'Ditutup',
            default => 'Terbuka',
        };
    }

    public function ticketCode(): string
    {
        return '#'.($this->ticket_code ?? 'TMN-'.str_pad((string) $this->getKey(), 3, '0', STR_PAD_LEFT));
    }

    public function hasPhoto(): bool
    {
        return filled($this->photo_path)
            && ! str_ends_with(strtolower($this->photo_path), '.svg')
            && Storage::disk(config('filesystems.media_disk'))->exists($this->photo_path);
    }

    public function photoUrl(): ?string
    {
        if (! $this->hasPhoto()) {
            return null;
        }

        return Storage::disk(config('filesystems.media_disk'))->url($this->photo_path);
    }
}
