@extends('layouts.app')
@section('title', 'Kategori barang')

@section('content')
    <x-admin-directory title="Kategori barang" name="kategori" resource="categories" :entries="$categories">
        <x-field-error name="category" />
    </x-admin-directory>
@endsection
