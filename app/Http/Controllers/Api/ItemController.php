<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Services\ItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ItemController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $items = Item::query()
            ->visible()
            ->with(['category', 'location', 'user'])
            ->withCount(['claims', 'comments'])
            ->search($request->string('q')->trim()->toString())
            ->type($request->string('type')->toString())
            ->category($request->integer('category') ?: null)
            ->location($request->integer('location') ?: null)
            ->status($request->string('status')->toString())
            ->sort($request->string('sort')->toString())
            ->paginate(max(1, min($request->integer('per_page', 12), 50)))
            ->withQueryString();

        return ItemResource::collection($items);
    }

    public function show(Request $request, Item $item): ItemResource
    {
        if ($item->is_taken_down && ! $request->user()?->isAdmin()) {
            abort(404);
        }

        return new ItemResource(
            $item->load(['category', 'location', 'user'])->loadCount(['claims', 'comments']),
        );
    }

    public function store(StoreItemRequest $request, ItemService $itemService): JsonResponse
    {
        $item = $itemService->create(
            $request->user(),
            $request->safe()->except('photo'),
            $request->file('photo'),
        );

        return (new ItemResource($item->load(['category', 'location', 'user'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateItemRequest $request, Item $item, ItemService $itemService): ItemResource
    {
        Gate::authorize('update', $item);

        $item = $itemService->update(
            $item,
            $request->safe()->except('photo'),
            $request->file('photo'),
        );

        return new ItemResource($item->load(['category', 'location', 'user']));
    }

    public function destroy(Item $item, ItemService $itemService): Response
    {
        Gate::authorize('delete', $item);

        $itemService->delete($item);

        return response()->noContent();
    }
}
