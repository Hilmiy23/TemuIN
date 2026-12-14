<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ClaimDecided;
use App\Notifications\HandoverEnded;
use App\Notifications\NewClaimReceived;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ClaimService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function submit(Item $item, User $claimant, array $data): Claim
    {
        $proofPath = $this->storeProofPhoto($data['proof_photo'] ?? null);

        try {
            $claim = DB::transaction(function () use ($item, $claimant, $data, $proofPath): Claim {
                $lockedItem = Item::query()
                    ->whereKey($item->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedItem->canReceiveClaims()) {
                    throw ValidationException::withMessages([
                        'answer' => 'Laporan ini sudah tidak menerima pengajuan baru.',
                    ]);
                }

                if ($lockedItem->claims()->where('claimant_id', $claimant->id)->exists()) {
                    throw ValidationException::withMessages([
                        'answer' => 'Anda sudah mengirim pengajuan untuk laporan ini.',
                    ]);
                }

                try {
                    $claim = $lockedItem->claims()->create([
                        'claimant_id' => $claimant->id,
                        'answer' => $data['answer'],
                        'proof_photo_path' => $proofPath,
                        'status' => 'pending',
                    ]);
                } catch (QueryException $exception) {
                    if ($this->isUniqueViolation($exception)) {
                        throw ValidationException::withMessages([
                            'answer' => 'Anda sudah mengirim pengajuan untuk laporan ini.',
                        ]);
                    }

                    throw $exception;
                }

                if ($lockedItem->status === 'open') {
                    $lockedItem->update(['status' => 'in_verification']);
                }

                return $claim;
            });
        } catch (Throwable $exception) {
            $this->deleteProofPhoto($proofPath);

            throw $exception;
        }

        $item->user->notify(new NewClaimReceived($claim->loadMissing(['claimant', 'item'])));

        return $claim->refresh();
    }

    public function decide(Claim $claim, bool $approve, ?string $note): Claim
    {
        [$decided, $others] = DB::transaction(function () use ($claim, $approve, $note): array {
            // Lock the report before any of its claims, just as submit() does.
            $item = Item::query()
                ->whereKey($claim->item_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedClaim = $item->claims()
                ->whereKey($claim->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedClaim->isPending()) {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini sudah diputuskan.',
                ]);
            }

            if (! $item->canReceiveClaims()) {
                throw ValidationException::withMessages(['decision' => 'Laporan ini sudah tidak aktif.']);
            }
            if ($approve && (blank($item->user->whatsapp) || blank($lockedClaim->claimant->whatsapp))) {
                throw ValidationException::withMessages(['decision' => 'Kedua pihak perlu melengkapi nomor WhatsApp di profil sebelum pengajuan disetujui.']);
            }

            $lockedClaim->update([
                'status' => $approve ? 'approved' : 'rejected',
                'decision_note' => $note,
                'decided_at' => now(),
            ]);

            $others = collect();

            if ($approve) {
                $others = $item->claims()
                    ->whereKeyNot($lockedClaim->id)
                    ->where('status', 'pending')
                    ->get();

                foreach ($others as $otherClaim) {
                    $otherClaim->update([
                        'status' => 'rejected',
                        'decision_note' => 'Pengajuan lain sudah disetujui untuk barang ini.',
                        'decided_at' => now(),
                    ]);
                }

                $item->update([
                    'status' => 'awaiting_handover',
                    'resolved_at' => null,
                ]);
            } elseif (! $item->claims()->where('status', 'pending')->exists()) {
                $item->update([
                    'status' => 'open',
                    'resolved_at' => null,
                ]);
            }

            return [$lockedClaim, $others];
        });

        foreach ($others as $otherClaim) {
            $otherClaim->claimant->notify(new ClaimDecided($otherClaim, false));
        }

        $decided->claimant->notify(new ClaimDecided($decided, $approve));

        return $decided->refresh();
    }

    public function finishHandover(Claim $claim, User $actor, ?string $cancellationReason = null): Claim
    {
        return DB::transaction(function () use ($claim, $actor, $cancellationReason): Claim {
            $item = Item::lockForUpdate()->findOrFail($claim->item_id);
            $current = $item->claims()->lockForUpdate()->findOrFail($claim->id);
            $current->setRelation('item', $item);
            $cancel = $cancellationReason !== null;
            Gate::forUser($actor)->authorize($cancel ? 'cancel' : 'confirm', $current);

            if ($cancel) {
                $current->update([
                    'status' => 'cancelled',
                    'cancellation_reason' => $cancellationReason,
                    'cancelled_at' => now(),
                ]);
            }
            $item->update([
                'status' => $cancel ? 'open' : 'resolved',
                'resolved_at' => $cancel ? null : now(),
            ]);
            $other = $actor->id === $item->user_id ? $current->claimant : $item->user;
            $other->notify(new HandoverEnded($current));

            return $current;
        });
    }

    private function storeProofPhoto(?UploadedFile $photo): ?string
    {
        if (! $photo instanceof UploadedFile) {
            return null;
        }

        $path = $photo->store('claims', 'local');
        if (! $path) {
            throw ValidationException::withMessages([
                'proof_photo' => 'Foto bukti gagal disimpan. Coba unggah kembali.',
            ]);
        }

        return $path;
    }

    private function deleteProofPhoto(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return str_contains($exception->getMessage(), 'UNIQUE')
            || str_contains($exception->getMessage(), 'Duplicate');
    }
}
