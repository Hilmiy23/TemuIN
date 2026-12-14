<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'stats' => [
                'items' => Item::query()->count(),
                'open' => Item::query()->whereIn('status', ['open', 'in_verification'])->count(),
                'resolved' => Item::query()->where('status', 'resolved')->count(),
                'returned' => Item::query()->where('status', 'resolved')->whereHas('approvedClaim')->count(),
                'users' => User::query()->count(),
                'pending_reports' => ItemReport::query()->where('status', 'pending')->count(),
                'pending_claims' => Claim::query()->where('status', 'pending')->count(),
            ],
            'recentItems' => Item::query()
                ->with(['user', 'category', 'location'])
                ->latest()
                ->limit(6)
                ->get(),
            'pendingReports' => ItemReport::query()
                ->with(['item', 'reporter'])
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
