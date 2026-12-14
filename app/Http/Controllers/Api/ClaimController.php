<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CancelHandoverRequest;
use App\Http\Requests\DecideClaimRequest;
use App\Http\Requests\StoreClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;
use App\Models\Item;
use App\Services\ClaimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ClaimController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $userId = $request->user()->id;

        $claims = Claim::query()
            ->where(function ($query) use ($userId): void {
                $query->where('claimant_id', $userId)
                    ->orWhereHas('item', fn ($itemQuery) => $itemQuery->where('user_id', $userId));
            })
            ->with(['item.category', 'item.location', 'item.user', 'claimant'])
            ->latest()
            ->paginate(20);

        return ClaimResource::collection($claims);
    }

    public function store(StoreClaimRequest $request, Item $item, ClaimService $claimService): JsonResponse
    {
        Gate::authorize('create', [Claim::class, $item]);

        $claim = $claimService->submit($item, $request->user(), $request->validated());

        return (new ClaimResource(
            $claim->load(['claimant', 'item.category', 'item.location', 'item.user']),
        ))->response()->setStatusCode(201);
    }

    public function decide(DecideClaimRequest $request, Claim $claim, ClaimService $claimService): ClaimResource
    {
        Gate::authorize('decide', $claim);

        $claim = $claimService->decide(
            $claim,
            $request->validated('decision') === 'approve',
            $request->validated('decision_note'),
        );

        return new ClaimResource(
            $claim->load(['claimant', 'item.category', 'item.location', 'item.user']),
        );
    }

    public function confirm(Request $request, Claim $claim, ClaimService $service): ClaimResource
    {
        $claim = $service->finishHandover($claim, $request->user());

        return new ClaimResource($claim->load(['claimant', 'item.category', 'item.location', 'item.user']));
    }

    public function cancel(CancelHandoverRequest $request, Claim $claim, ClaimService $service): ClaimResource
    {
        $claim = $service->finishHandover($claim, $request->user(), $request->validated('reason'));

        return new ClaimResource($claim->load(['claimant', 'item.category', 'item.location', 'item.user']));
    }
}
