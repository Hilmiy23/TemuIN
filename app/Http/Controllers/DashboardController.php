<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        $tab = in_array($tab, ['laporan', 'masuk', 'klaim'], true) ? $tab : 'laporan';
        $user = $request->user();

        $myItems = $user->items()
            ->with(['category', 'location'])
            ->withCount('claims')
            ->latest()
            ->get();

        $incomingClaims = Claim::query()
            ->whereHas('item', fn ($query) => $query->where('user_id', $user->id))
            ->with(['item.location', 'claimant'])
            ->latest()
            ->get();

        $myClaims = $user->claims()
            ->with(['item.category', 'item.location', 'item.user'])
            ->latest()
            ->get();

        return view('dashboard', [
            'tab' => $tab,
            'myItems' => $myItems,
            'pending' => $incomingClaims->where('status', 'pending')->groupBy('item_id'),
            'decided' => $incomingClaims->where('status', '!=', 'pending')->sortByDesc('decided_at'),
            'myClaims' => $myClaims,
            'counts' => [
                'laporan' => $myItems->count(),
                'masuk' => $incomingClaims->where('status', 'pending')->count(),
                'klaim' => $myClaims->count(),
            ],
        ]);
    }
}
