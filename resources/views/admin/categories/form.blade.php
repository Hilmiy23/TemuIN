@extends('layouts.app')
@section('title', $category ? 'Ubah kategori' : 'Tambah kategori')

@section('content')
    <div class="page">
        <h1>@yield('title')</h1>
        <x-admin-nav />
        <form method="POST" action="{{ $category ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="mt-6 space-y-6">
            @csrf
            @if ($category) @method('PATCH') @endif
            <x-input name="name" label="Nama kategori" :value="$category?->name" required maxlength="80" hint="Pilih nama yang mudah dikenali, misalnya “Alat tulis”." />
            <button class="btn btn-primary">{{ $category ? 'Simpan perubahan' : 'Tambah kategori' }}</button>
            <a class="btn btn-ghost" href="{{ route('admin.categories.index') }}">Batal</a>
        </form>
    </div>
@endsection
