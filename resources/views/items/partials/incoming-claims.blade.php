@if ($incomingClaims->isNotEmpty() && filled($viewer->whatsapp))
    <section id="klaim-masuk">
        <h2>{{ $item->isLost() ? 'Penemuan masuk' : 'Klaim masuk' }} ({{ $incomingClaims->count() }})</h2>
        <p class="mt-3 font-semibold">{{ $item->verification_question }}</p>
        @error('decision')<p class="error" role="alert">{{ $message }}</p>@enderror
        @foreach ($incomingClaims as $claim)
            <article id="pengajuan-{{ $claim->id }}" class="space-y-3 border-b border-line py-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3>{{ $claim->claimant->name }}</h3>
                    <x-status-badge :status="$claim->status" />
                </div>
                <p class="hint">Diajukan {{ $claim->created_at->translatedFormat('j M Y, H:i') }}</p>
                <p class="whitespace-pre-line">{{ $claim->answer }}</p>
                @if ($claim->proofPhotoUrl())
                    <a class="link" href="{{ $claim->proofPhotoUrl() }}" target="_blank" rel="noopener noreferrer">Lihat foto bukti</a>
                @endif
                @can('decide', $claim)
                    <form method="POST" action="{{ route('claims.decide', $claim) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="claim_id" value="{{ $claim->id }}">
                        <label class="label" for="note-{{ $claim->id }}">Catatan untuk pengaju (opsional)</label>
                        <textarea class="field" rows="2" name="decision_note" id="note-{{ $claim->id }}" maxlength="500" @if (old('claim_id') == $claim->id && $errors->has('decision_note')) aria-invalid="true" aria-describedby="decision_note-error" @endif>{{ old('claim_id') == $claim->id ? old('decision_note') : '' }}</textarea>
                        @if (old('claim_id') == $claim->id)<x-field-error name="decision_note" />@endif
                        <p class="rounded-lg bg-amber-bg p-3 text-sm">{{ blank($claim->claimant->whatsapp) ? 'Pengaju perlu melengkapi nomor WhatsApp sebelum Anda bisa menyetujui pengajuan ini.' : 'Setelah disetujui, Anda bisa mengatur serah terima. Pengajuan lain yang masih menunggu akan ditolak.' }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button class="btn btn-primary" name="decision" value="approve" @disabled(blank($claim->claimant->whatsapp)) data-confirm="Setujui pengajuan dari {{ $claim->claimant->name }} dan buka kontak WhatsApp untuk serah terima?">{{ $item->isLost() ? 'Terima penemuan' : 'Setujui klaim' }}</button>
                            <button class="btn btn-outline text-lost" name="decision" value="reject">{{ $item->isLost() ? 'Tolak penemuan' : 'Tolak klaim' }}</button>
                        </div>
                    </form>
                @else
                    @include('items.partials.decision')
                @endcan
            </article>
        @endforeach
    </section>
@endif
