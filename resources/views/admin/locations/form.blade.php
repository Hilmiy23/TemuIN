@extends('layouts.app')
@section('title', $location ? 'Ubah lokasi' : 'Tambah lokasi')

@section('content')
    <div class="page">
        <h1>@yield('title')</h1>
        <x-admin-nav />
        <form method="POST" action="{{ $location ? route('admin.locations.update', $location) : route('admin.locations.store') }}" class="mt-6 space-y-6">
            @csrf
            @if ($location) @method('PATCH') @endif
            <x-input name="name" label="Nama lokasi" :value="$location?->name" required maxlength="100" hint="Gunakan nama yang biasa dipakai di kampus, misalnya “Gedung A10 (FT)”." />
            <x-input name="code" label="Kode lokasi" :value="$location?->code" required maxlength="12" hint="Gunakan kode yang unik, misalnya A10. Kode boleh memuat huruf, angka, dan tanda hubung." />
            <button class="btn btn-primary">{{ $location ? 'Simpan perubahan' : 'Tambah lokasi' }}</button>
            <a class="btn btn-ghost" href="{{ route('admin.locations.index') }}">Batal</a>
        </form>
    </div>
@endsection
