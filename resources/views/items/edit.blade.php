@extends('layouts.app')
@section('title', 'Ubah laporan')
@section('cancel', route('items.show', $item))

@section('content')
    <div class="page">
        <h1>Ubah laporan</h1>
        <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            @include('items._form', ['cancelUrl' => route('items.show', $item)])
        </form>
    </div>
@endsection
