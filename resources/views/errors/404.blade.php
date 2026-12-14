@extends('layouts.app')
@section('title', 'Halaman tidak ditemukan')

@section('content')
    <div class="page space-y-5">
        <p class="font-bold text-lost">404</p>
        <h1>Halaman tidak ditemukan</h1>
        <p>Periksa alamatnya atau kembali ke pencarian.</p>
        <a class="btn btn-primary" href="{{ route('home') }}">Cari barang</a>
        <a class="btn btn-ghost" href="{{ route('pages.guide') }}">Panduan</a>
        @auth<a class="btn btn-ghost" href="{{ route('dashboard') }}">Aktivitas saya</a>@endauth
    </div>
@endsection
