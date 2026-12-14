@extends('layouts.app')
@section('title', 'Ubah laporan')
@section('cancel', route('admin.items.index'))

@section('content')
    <div class="page">
        <h1>Ubah laporan</h1>
        <p class="hint">{{ $item->ticketCode() }} · {{ $item->user->name }}</p>
        <x-admin-nav />
        @if ($item->is_taken_down)
            <p class="mt-4 rounded-lg bg-lost-bg p-4 text-lost">Laporan ini diturunkan. Menyimpan perubahan tidak akan memulihkannya.</p>
        @endif
        @if ($item->approved_claim_exists || $item->pending_claims_exists)
            <p class="mt-5">Status laporan mengikuti pengajuan dan serah terima. <x-status-badge :status="$item->status" /></p>
        @else
            <form method="POST" action="{{ route('items.status', $item) }}" class="panel mt-5">
                @csrf
                @method('PATCH')
                @include('items.partials.status')
            </form>
        @endif
        <form method="POST" action="{{ route('admin.items.update', $item) }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            @include('items._form', ['cancelUrl' => route('admin.items.index')])
        </form>
    </div>
@endsection
