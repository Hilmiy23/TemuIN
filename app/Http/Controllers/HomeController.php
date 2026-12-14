<?php

namespace App\Http\Controllers;

use App\Http\ItemSearch;
use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $filters = ItemSearch::filters($request);

        $items = Item::query()
            ->visible()
            ->whereIn('status', ['open', 'in_verification'])
            ->with('location')
            ->search($filters['q'])
            ->type($filters['type'])
            ->category($filters['category'])
            ->location($filters['location'])
            ->status($filters['status'])
            ->sort($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        if ($items->currentPage() > $items->lastPage()) {
            return redirect()->route('home', array_filter($filters, 'filled'));
        }

        return view('home', [
            'items' => $items,
            'categories' => Category::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }
}
