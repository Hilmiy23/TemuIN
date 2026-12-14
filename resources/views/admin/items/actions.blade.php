<div class="flex flex-wrap items-start gap-2 lg:justify-end">
    <a class="btn btn-outline" href="{{ route('admin.items.edit', $item) }}">Ubah laporan</a>
    @if ($item->is_taken_down)
        <form method="POST" action="{{ route('admin.items.restore', $item) }}">
            @csrf
            @method('PATCH')
            <button class="btn btn-primary">Pulihkan</button>
        </form>
    @else
        @php $retry = old('item_id') == $item->id && $errors->has('reason'); @endphp
        <details class="open:w-full" @if ($retry) open @endif>
            <summary class="btn text-lost hover:bg-lost-bg">Turunkan</summary>
            <form class="mt-2 space-y-3" method="POST" action="{{ route('admin.items.takedown', $item) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="item_id" value="{{ $item->id }}">
                <label for="reason-{{ $item->id }}" class="label">Mengapa laporan perlu diturunkan?</label>
                <textarea name="reason" id="reason-{{ $item->id }}" class="field" required rows="3" minlength="10" maxlength="500" @if($retry) aria-invalid="true" aria-describedby="reason-error" @endif>{{ $retry ? old('reason') : '' }}</textarea>
                @if ($retry)<x-field-error name="reason" />@endif
                <p class="hint">Pembuat laporan bisa membaca alasan ini.</p>
                <button class="btn btn-danger">Turunkan laporan</button>
            </form>
        </details>
    @endif
</div>
