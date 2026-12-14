<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelHandoverRequest;
use App\Http\Requests\DecideClaimRequest;
use App\Http\Requests\StoreClaimRequest;
use App\Models\Claim;
use App\Models\Item;
use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClaimController extends Controller
{
    public function proof(Claim $claim): StreamedResponse
    {
        Gate::authorize('view', $claim);
        Gate::authorize('view', $claim->item);

        $disk = Storage::disk('local');
        abort_unless($claim->proof_photo_path && $disk->exists($claim->proof_photo_path), 404);

        return $disk->response($claim->proof_photo_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function store(StoreClaimRequest $request, Item $item, ClaimService $claimService): RedirectResponse
    {
        Gate::authorize('create', [Claim::class, $item]);

        $claimService->submit($item, $request->user(), $request->validated());

        return back()->with('status', $item->isLost() ? 'Bukti terkirim. Pemilik akan memeriksa penemuan Anda.' : 'Klaim terkirim. Penemu akan memeriksa jawaban Anda.');
    }

    public function decide(DecideClaimRequest $request, Claim $claim, ClaimService $claimService): RedirectResponse
    {
        if (! $claim->isPending() && $claim->item->user_id === $request->user()->id && ! $claim->item->is_taken_down) {
            return redirect()->to(route('items.show', $claim->item).'#pengajuan-'.$claim->id)
                ->with('status', 'Pengajuan ini sudah diputuskan.');
        }

        Gate::authorize('decide', $claim);

        $claimService->decide(
            $claim,
            $request->validated('decision') === 'approve',
            $request->validated('decision_note'),
        );

        return redirect()->to(route('items.show', $claim->item).'#pengajuan-'.$claim->id)->with('status', 'Keputusan tersimpan.');
    }

    public function confirm(Request $request, Claim $claim, ClaimService $service): RedirectResponse
    {
        $service->finishHandover($claim, $request->user());

        return back()->with('status', 'Barang sudah diterima. Laporan selesai.');
    }

    public function cancel(CancelHandoverRequest $request, Claim $claim, ClaimService $service): RedirectResponse
    {
        $service->finishHandover($claim, $request->user(), $request->validated('reason'));

        return back()->with('status', 'Serah terima dibatalkan. Laporan kembali terbuka.');
    }
}
