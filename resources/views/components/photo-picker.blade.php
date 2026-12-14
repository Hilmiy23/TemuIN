@props(['name', 'label', 'current' => null, 'required' => false])
@php
    $limit = min(\Illuminate\Http\UploadedFile::getMaxFilesize(), ($name === 'avatar' ? 2 : 4) * 1024 ** 2);
    $size = $limit % (1024 ** 2) === 0 ? ($limit / 1024 ** 2).' MB' : floor($limit / 1024).' KB';
    $dimensions = $name === 'avatar' ? '4.000' : '6.000';
@endphp
<div x-data="photoPicker" data-max-bytes="{{ $limit }}">
    <label class="label" for="{{ $name }}">{{ $label }} {{ $required ? '(wajib)' : '(opsional)' }}</label>
    @if ($current)
        <div class="mb-3 flex items-center gap-3" x-show="!preview">
            <img class="size-20 rounded-lg object-cover" src="{{ $current }}" alt="{{ $label }} saat ini" data-photo>
            <p class="text-sm text-muted">Pilih foto baru hanya jika Anda ingin menggantinya.</p>
        </div>
    @endif
    <input class="field" id="{{ $name }}" name="{{ $name }}" type="file" accept="image/jpeg,image/png,image/webp" x-ref="file" @change="select($event.target.files[0])"
           @required($required) aria-describedby="{{ $name }}-hint {{ $name }}-error" @error($name) aria-invalid="true" @enderror>
    <p class="hint" id="{{ $name }}-hint">JPG, PNG, atau WebP hingga {{ $size }} dan {{ $dimensions }} × {{ $dimensions }} piksel. @if ($name !== 'avatar')Tutupi data pribadi.@endif
        @if ($errors->any() && ($name !== 'proof_photo' || $errors->hasAny(['answer', 'proof_photo'])))
            {{ $required ? 'Pilih kembali foto bukti sebelum mengirim.' : 'Pilih kembali foto jika ingin menyertakannya.' }}
        @endif
    </p>
    <p id="{{ $name }}-error" class="error empty:hidden" role="alert" x-ref="error" data-size-message="Pilih foto berukuran maksimal {{ $size }}.">{{ $errors->first($name) }}</p>
    <div class="mt-3 flex flex-wrap items-center gap-3" x-show="selected" x-cloak>
        <template x-if="preview">
            <img :src="preview" alt="Pratinjau {{ strtolower($label) }}" class="max-h-44 max-w-full rounded-lg object-contain">
        </template>
        <button type="button" class="btn btn-outline" @click="clear()">Batalkan pilihan foto</button>
    </div>
    @if ($name === 'avatar' && $current)
        <label class="mt-2 flex min-h-11 items-center gap-2 text-sm" x-show="!preview">
            <input type="checkbox" class="size-5" name="remove_avatar" value="1" :disabled="!!preview" @checked(old('remove_avatar'))> Hapus foto profil saat disimpan
        </label>
    @endif
</div>
