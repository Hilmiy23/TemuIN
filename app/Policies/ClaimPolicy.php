<?php

namespace App\Policies;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;

class ClaimPolicy
{
    public function view(User $user, Claim $claim): bool
    {
        return $user->isAdmin()
            || $claim->claimant_id === $user->id
            || $claim->item->user_id === $user->id;
    }

    public function create(User $user, Item $item): bool
    {
        return $item->canReceiveClaims()
            && $item->user_id !== $user->id
            && ! $item->claims()->where('claimant_id', $user->id)->exists();
    }

    public function decide(User $user, Claim $claim): bool
    {
        return $claim->isPending()
            && $claim->item->canReceiveClaims()
            && $claim->item->user_id === $user->id;
    }

    public function confirm(User $user, Claim $claim): bool
    {
        $ownerId = $claim->item->isLost() ? $claim->item->user_id : $claim->claimant_id;

        return $claim->handoverActive() && $user->id === $ownerId;
    }

    public function cancel(User $user, Claim $claim): bool
    {
        return $claim->handoverActive() && in_array($user->id, [$claim->item->user_id, $claim->claimant_id], true);
    }
}
