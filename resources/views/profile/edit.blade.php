@extends('layouts.app')
@section('title', blank($user->whatsapp) ? 'Lengkapi profil' : 'Profil saya')

@section('content')
    <div class="page">
        @php $completing = blank($user->whatsapp); @endphp
        <h1>{{ $completing ? 'Lengkapi profil' : 'Profil saya' }}</h1>
        @if ($completing)
            <p class="mt-3">Periksa nama dan masukkan nomor WhatsApp aktif untuk mengatur serah terima barang.</p>
        @else
            <p class="hint">{{ $user->isAdmin() ? 'Admin' : 'Anggota' }} sejak {{ $user->created_at->translatedFormat('F Y') }}</p>
        @endif
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf
            @method('PATCH')
            @unless ($completing)<x-photo-picker name="avatar" label="Foto profil" :current="$user->avatarUrl()" />@endunless
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Nama lengkap" :value="$user->name" autocomplete="name" maxlength="80" required />
                <div>
                    <label class="label" for="email">Email akun</label>
                    <input class="field bg-paper" id="email" name="email" type="email" value="{{ $user->email }}" readonly>
                    <x-field-error name="email" />
                </div>
            </div>
            <x-input name="whatsapp" label="Nomor WhatsApp" type="tel" autocomplete="tel" maxlength="16" required :value="$user->whatsapp" hint="Gunakan awalan 08, 628, atau +628 tanpa spasi. Hanya pihak yang mengatur serah terima dengan Anda yang bisa melihat nomor ini." />
            @if (! $completing && $user->canUsePassword())
            <div class="space-y-4 border-t border-line pt-5">
                <h2>Ganti kata sandi</h2>
                <p class="text-muted">Kosongkan bagian ini jika Anda ingin tetap memakai kata sandi saat ini.</p>
                <x-input name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="password" label="Kata sandi baru" type="password" autocomplete="new-password" minlength="8" hint="Gunakan sedikitnya 8 karakter, termasuk huruf dan angka." />
                    <x-input name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" />
                </div>
            </div>
            @endif
            <button class="btn btn-primary">{{ $completing ? 'Simpan dan lanjutkan' : 'Simpan perubahan' }}</button>
        </form>
        <details class="mt-8 border-t border-line pt-4" x-data @if($errors->userDeletion->any()) open @endif>
            <summary class="link text-lost">Hapus akun</summary>
            @error('handover', 'userDeletion')<p class="error" role="alert">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('profile.destroy') }}" class="space-y-4 rounded-xl bg-lost-bg p-4" data-confirm="Hapus akun Anda beserta seluruh laporan dan riwayat pengajuan?">
                @csrf
                @method('DELETE')
                <p>Profil, laporan, dan riwayat pengajuan Anda akan ikut terhapus. Tindakan ini tidak bisa dibatalkan.</p>
                @if ($user->google_id && ! $user->canUsePassword())
                    <div>
                        <label class="label" for="confirm_email">Ketik alamat email Anda untuk mengonfirmasi</label>
                        <input class="field" type="email" id="confirm_email" name="confirm_email" required @error('confirm_email', 'userDeletion') aria-invalid="true" aria-describedby="delete-error" @enderror>
                        @error('confirm_email', 'userDeletion')<p id="delete-error" class="error">{{ $message }}</p>@enderror
                    </div>
                @else
                    <div>
                        <label class="label" for="delete_password">Konfirmasi kata sandi Anda</label>
                        <x-password id="delete_password" label="Konfirmasi kata sandi Anda" name="password" autocomplete="current-password" required :aria-invalid="$errors->userDeletion->has('password') ? 'true' : null" aria-describedby="delete-error" />
                        @error('password', 'userDeletion')<p id="delete-error" class="error">{{ $message }}</p>@enderror
                    </div>
                @endif
                <button class="btn btn-danger">Hapus akun permanen</button>
                <button type="button" class="btn btn-ghost" @click="$el.form.reset(); $root.open = false; $root.querySelector('summary').focus()">Batal</button>
            </form>
        </details>
    </div>
@endsection
