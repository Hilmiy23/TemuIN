<?php

namespace App\Http\Controllers;

use App\Http\ItemSearch;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Requests\UpdateItemStatusRequest;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\Location;
use App\Services\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function show(Request $request, Item $item, ItemService $itemService): View
    {
        if ($item->is_taken_down && ! $request->user()?->isAdmin()) {
            abort(404);
        }

        $viewer = $request->user();
        $isOwner = $viewer && $viewer->id === $item->user_id;
        $item->load([
            'category',
            'location',
            'user',
            'comments.user',
            'claims' => fn ($claims) => $claims->when(! $isOwner, fn ($query) => $query->where('claimant_id', $viewer?->id))
                ->with('claimant')->latest(),
        ]);

        $item->claims->each->setRelation('item', $item);

        $myClaim = $viewer ? $item->claims->firstWhere('claimant_id', $viewer->id) : null;
        $canClaim = $viewer ? Gate::allows('create', [Claim::class, $item]) : false;
        $incomingClaims = $isOwner ? $item->claims->sortByDesc(fn ($claim) => $claim->isPending()) : collect();

        return view('items.show', [
            'item' => $item,
            'viewer' => $viewer,
            'myClaim' => $myClaim,
            'canClaim' => $canClaim,
            'canReport' => Gate::allows('create', [ItemReport::class, $item]),
            'search' => ItemSearch::context($request),
            'isOwner' => $isOwner,
            'incomingClaims' => $incomingClaims,
            'similarItems' => $itemService->similarItems($item),
        ]);
    }

    public function create(): View
    {
        return view('items.create', [
            'categories' => Category::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreItemRequest $request, ItemService $itemService): RedirectResponse
    {
        $item = $itemService->create(
            $request->user(),
            $request->safe()->except('photo'),
            $request->file('photo'),
        );

        return redirect()
            ->route('items.show', $item)
            ->with('status', 'Laporan Anda sudah terbit.');
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return view('items.edit', [
            'item' => $item,
            'categories' => Category::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item, ItemService $itemService): RedirectResponse
    {
        Gate::authorize('update', $item);

        $itemService->update(
            $item,
            $request->safe()->except('photo'),
            $request->file('photo'),
        );

        return redirect()
            ->route('items.show', $item)
            ->with('status', 'Perubahan tersimpan.');
    }

    public function destroy(Item $item, ItemService $itemService): RedirectResponse
    {
        Gate::authorize('delete', $item);

        $itemService->delete($item);

        return redirect()
            ->route('dashboard', ['tab' => 'laporan'])
            ->with('status', 'Laporan dihapus.');
    }

    public function updateStatus(UpdateItemStatusRequest $request, Item $item, ItemService $itemService): RedirectResponse
    {
        Gate::authorize('resolve', $item);

        $itemService->changeStatus($item, $request->validated('status'));

        return back()->with('status', 'Status laporan diperbarui.');
    }
}
