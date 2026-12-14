@extends('layouts.app')
@section('title', 'Lokasi di kampus')

@section('content')
    <x-admin-directory title="Lokasi di kampus" name="lokasi" resource="locations" :entries="$locations">
        <x-field-error name="location" />
    </x-admin-directory>
@endsection
