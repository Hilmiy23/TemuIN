@extends('layouts.app')
@section('title', 'Buat laporan')
@section('cancel', route('home'))

@section('content')
    <div class="page">
        <h1>Buat laporan</h1>
        <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data">
            @csrf
            @include('items._form', ['item' => null, 'cancelUrl' => route('home')])
        </form>
    </div>
@endsection
