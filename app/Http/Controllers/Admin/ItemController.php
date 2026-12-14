<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TakedownItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Notifications\ItemModerated;
use App\Services\ItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString(),
            'status' => $request->string('status')->toString(),
            'takedown' => $request->string('takedown')->toString(),
        ];

        $items = Item::query()
            ->with(['user', 'category', 'location'])
            ->withCount(['claims', 'reports'])
            ->when($filters['q'] !== '', fn ($query) => $query->search($filters['q']))
            ->when($filters['status'] !== '', function ($query) use ($filters) {
                if ($filters['status'] === 'active') {
                    return $query->whereIn('status', ['open', 'in_verification']);
                }

                return $query->where('status', $filters['status']);
            })
            ->when($filters['takedown'] === '1', fn ($query) => $query->where('is_taken_down', true))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.items.index', [
            'items' => $items,
            'filters' => $filters,
        ]);
    }

    public function edit(Item $item): View
    {
        Gate::authorize('update', $item);

        return view('admin.items.edit', [
            'item' => $item->load(['category', 'location', 'user'])->loadExists(['approvedClaim', 'pendingClaims']),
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
            ->route('admin.items.index')
            ->with('status', 'Perubahan tersimpan.');
    }

    public function takedown(TakedownItemRequest $request, Item $item): RedirectResponse
    {
        DB::transaction(fn () => $item->update([
            'is_taken_down' => true,
            'takedown_reason' => $request->validated('reason'),
        ]));

        $item->user->notify(new ItemModerated($item, false));

        return back()->with('status', 'Laporan “'.$item->title.'” sudah diturunkan.');
    }

    public function restore(Item $item): RedirectResponse
    {
        DB::transaction(fn () => $item->update([
            'is_taken_down' => false,
            'takedown_reason' => null,
        ]));

        $item->user->notify(new ItemModerated($item, true));

        return back()->with('status', 'Laporan dipulihkan. Laporan aktif akan kembali muncul di pencarian.');
    }
}
