@if ($claim->decision_note)
    <div>
        <p class="text-sm font-bold">Catatan keputusan</p>
        <p class="mt-1 whitespace-pre-line">{{ $claim->decision_note }}</p>
    </div>
@endif
@if ($claim->status === 'cancelled')
    <p class="whitespace-pre-line"><strong>Alasan pembatalan</strong><br>{{ $claim->cancellation_reason }}</p>
@elseif ($claim->isApproved() && $item->status === 'resolved')
    <p>Serah terima selesai.</p>
@elseif ($claim->handoverActive())
    @if ($contact = $claim->contactFor($viewer))
        <p>{{ $contact['name'] }} · {{ $contact['whatsapp'] }}</p>
        @if ($contact['wa_url'])
            <a class="btn btn-outline" href="{{ $contact['wa_url'] }}" rel="noopener noreferrer" target="_blank">Hubungi via WhatsApp</a>
        @else
            <p class="text-sm text-muted">Nomor simulasi. Tautan WhatsApp dinonaktifkan.</p>
        @endif
    @endif
    @can('confirm', $claim)
        <p>Konfirmasikan penerimaan setelah barang ada di tangan Anda.</p>
        <form method="POST" action="{{ route('claims.confirm', $claim) }}" data-confirm="Barang sudah Anda terima? Laporan akan selesai dan kontak WhatsApp akan disembunyikan.">
            @csrf
            @method('PATCH')
            <button class="btn btn-primary">Konfirmasi barang diterima</button>
        </form>
    @else
        <p>Setelah barang diserahkan, minta pemilik mengonfirmasi penerimaan di sini.</p>
    @endcan
    @can('cancel', $claim)
        <details @if ($errors->handover->has('reason')) open @endif>
            <summary class="link text-lost">Batalkan serah terima</summary>
            <form method="POST" class="space-y-3" action="{{ route('claims.cancel', $claim) }}" data-confirm="Batalkan serah terima? Laporan akan dibuka kembali dan kontak WhatsApp akan disembunyikan.">
                @csrf
                @method('PATCH')
                <label class="label" for="cancel-reason">Alasan pembatalan</label>
                <textarea class="field" id="cancel-reason" name="reason" maxlength="500" rows="3" required @error('reason', 'handover') aria-invalid="true" aria-describedby="cancel-reason-error" @enderror>{{ $errors->handover->any() ? old('reason') : '' }}</textarea>
                @error('reason', 'handover')<p class="error" id="cancel-reason-error" role="alert">{{ $message }}</p>@enderror
                <button class="btn btn-danger">Batalkan dan buka kembali laporan</button>
            </form>
        </details>
    @endcan
@endif
