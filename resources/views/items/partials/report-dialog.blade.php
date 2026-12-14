@if ($canReport)
    <details class="mt-5 border-t border-line pt-2" @if($errors->hasAny(['reason', 'details'])) open @endif>
        <summary class="link">Adukan laporan ini</summary>
        <form method="POST" action="{{ route('reports.store', $item) }}" class="panel mt-2 space-y-4">
            @csrf
            <div>
                <label for="reason" class="label">Alasan pengaduan</label>
                <select id="reason" name="reason" required class="field" @error('reason') aria-invalid="true" aria-describedby="reason-error" @enderror>
                    @foreach (['spam' => 'Spam atau duplikat', 'fraud' => 'Penipuan atau klaim palsu', 'inappropriate' => 'Konten tidak pantas', 'other' => 'Lainnya'] as $reason => $label)
                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-field-error name="reason" />
            </div>
            <div>
                <label for="details" class="label">Apa yang perlu diperiksa admin?</label>
                <textarea id="details" name="details" rows="3" maxlength="1000" class="field" aria-describedby="details-help @error('details') details-error @enderror" @error('details') aria-invalid="true" @enderror>{{ old('details') }}</textarea>
                <p class="hint" id="details-help">Wajib diisi jika Anda memilih Lainnya.</p>
                <x-field-error name="details" />
            </div>
            <button class="btn btn-outline">Kirim pengaduan</button>
        </form>
    </details>
@elseif ($viewer && ! $isOwner && ! $item->is_taken_down)
    <p class="hint mt-5 border-t border-line pt-4">Anda sudah mengadukan laporan ini.</p>
@endif
