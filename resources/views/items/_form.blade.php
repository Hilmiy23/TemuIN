@php $type = $item?->type ?? old('type', ''); @endphp
<div class="mt-6 space-y-6" x-data="{ type: @js($type) }">
    @if ($item)
        <p class="rounded-lg bg-paper p-3">Jenis laporan · <strong>{{ $item->isFound() ? 'Temuan' : 'Kehilangan' }}</strong></p>
    @else
        <fieldset>
            <legend class="label">Apa yang terjadi?</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['lost' => 'Saya kehilangan barang', 'found' => 'Saya menemukan barang'] as $value => $text)
                    <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-lg border border-line-strong px-3 py-2 font-bold has-checked:border-found has-checked:bg-found-bg has-checked:text-found has-checked:ring-1 has-checked:ring-found">
                        <input type="radio" class="size-4 shrink-0" name="type" value="{{ $value }}" x-model="type" @checked($type === $value) required aria-describedby="type-hint @error('type') type-error @enderror" @error('type') aria-invalid="true" @enderror>
                        {{ $text }}
                    </label>
                @endforeach
            </div>
            <p class="hint" id="type-hint">Jenis laporan tidak bisa diubah setelah dikirim.</p>
            <x-field-error name="type" />
        </fieldset>
    @endif
    <x-input name="title" label="Nama dan ciri barang" :value="$item?->title" maxlength="120" placeholder="Contoh: dompet kulit hitam" required />
    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <label class="label" for="category_id">Kategori</label>
            <select class="field" name="category_id" id="category_id" required @error('category_id') aria-invalid="true" aria-describedby="category_id-error" @enderror>
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $item?->category_id) == $category->id)>{{ $category->name }}</option>@endforeach
            </select>
            <x-field-error name="category_id" />
        </div>
        <div>
            <label class="label" for="incident_date" x-text="type === 'found' ? 'Tanggal ditemukan' : type === 'lost' ? 'Tanggal hilang' : 'Tanggal kejadian'">Tanggal kejadian</label>
            <input type="date" class="field" name="incident_date" id="incident_date" required max="{{ today()->toDateString() }}" value="{{ old('incident_date', $item?->incident_date?->toDateString()) }}" @error('incident_date') aria-invalid="true" aria-describedby="incident_date-error" @enderror>
            <x-field-error name="incident_date" />
        </div>
    </div>
    <div>
        <label class="label" for="location_id" x-text="type === 'found' ? 'Lokasi penemuan' : type === 'lost' ? 'Lokasi terakhir terlihat' : 'Lokasi'">Lokasi</label>
        <select class="field" name="location_id" id="location_id" required @error('location_id') aria-invalid="true" aria-describedby="location_id-error" @enderror>
            <option value="">Pilih lokasi di Kampus Ketintang</option>
            @foreach ($locations as $location)<option value="{{ $location->id }}" @selected(old('location_id', $item?->location_id) == $location->id)>{{ $location->name }}</option>@endforeach
        </select>
        <x-field-error name="location_id" />
    </div>
    <x-input name="specific_location" label="Di bagian mana?" :value="$item?->specific_location" maxlength="120" placeholder="Misalnya lantai 3, Lab RPL A100303" required />
    <div>
        <label class="label" for="description">Keterangan untuk pembaca</label>
        <p class="hint mb-2" id="description-hint">
            <span x-show="type === 'found'">Sebutkan tempat penitipan jika ada. Sisakan satu ciri khusus untuk memeriksa klaim.</span>
            <span x-show="type !== 'found'">Jelaskan ciri barang dan kapan terakhir kali Anda melihatnya.</span>
            Tulis sedikitnya 20 karakter.
        </p>
        <textarea class="field" id="description" name="description" rows="3" minlength="20" maxlength="2000" required aria-describedby="description-hint @error('description') description-error @enderror" @error('description') aria-invalid="true" @enderror>{{ old('description', $item?->description) }}</textarea>
        <x-field-error name="description" />
    </div>
    <x-photo-picker name="photo" label="Foto barang" :current="$item?->photoUrl()" />
    <x-input name="verification_question" label="Pertanyaan verifikasi" :value="$item?->verification_question" minlength="10" maxlength="200" required
             hint="Tanyakan satu ciri khusus, misalnya “Apa warna lapisan dalam dompet?” Rahasiakan jawabannya dari keterangan dan foto." />
    <div class="flex flex-wrap gap-3">
        <button class="btn btn-primary max-sm:w-full" @unless ($item) x-text="type === 'found' ? 'Kirim laporan temuan' : type === 'lost' ? 'Kirim laporan kehilangan' : 'Kirim laporan'" @endunless>{{ $item ? 'Simpan perubahan' : 'Kirim laporan' }}</button>
        <a href="{{ $cancelUrl }}" class="btn btn-ghost max-sm:w-full">Batal</a>
    </div>
</div>
