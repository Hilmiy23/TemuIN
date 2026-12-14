<?php

namespace App\Policies;

use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;

class ItemReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user, Item $item): bool
    {
        return ! $item->is_taken_down
            && $item->user_id !== $user->id
            && ! $item->reports()->where('reporter_id', $user->id)->exists();
    }

    public function review(User $user, ItemReport $report): bool
    {
        return $user->isAdmin();
    }
}
