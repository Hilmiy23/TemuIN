<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Item $item): bool
    {
        if (! $item->is_taken_down) {
            return true;
        }

        return $user?->isAdmin() ?? false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Item $item): bool
    {
        return $user->isAdmin() || $item->user_id === $user->id;
    }

    public function delete(User $user, Item $item): bool
    {
        return ! $item->awaitingHandover() && $this->update($user, $item);
    }

    public function resolve(User $user, Item $item): bool
    {
        return $this->update($user, $item);
    }

    public function report(User $user, Item $item): bool
    {
        return ! $item->is_taken_down && $item->user_id !== $user->id;
    }
}
