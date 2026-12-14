@extends('layouts.app')
@section('title', 'Akses terbatas')

@section('content')
    <div class="page space-y-5">
        <p class="font-bold text-lost">403</p>
        <h1>Anda tidak punya akses ke halaman ini.</h1>
        <a class="btn btn-primary" href="{{ route('home') }}">Cari barang</a>
        @auth<a class="btn btn-ghost" href="{{ route('dashboard') }}">Aktivitas saya</a>@endauth
    </div>
@endsection
