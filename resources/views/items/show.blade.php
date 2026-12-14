@extends('layouts.app')
@section('title', $item->title)

@section('content')
    <div class="container-page pt-2 sm:pt-3">
        <a class="link mb-3 gap-2 no-underline hover:underline sm:mb-4" href="{{ route('home', $search) }}">
            <span aria-hidden="true">‹</span>{{ $search ? 'Kembali ke hasil pencarian' : 'Cari barang' }}
        </a>
        @if ($item->is_taken_down)
            <p class="mb-5 rounded-lg bg-lost-bg p-4 text-lost">Laporan ini diturunkan. Hanya admin yang bisa membuka halaman ini.</p>
        @endif
        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)] lg:grid-rows-[auto_1fr] lg:gap-x-12 lg:gap-y-8">
            @include('items.partials.summary')
            <aside id="klaim" class="min-w-0 space-y-5 lg:col-start-2 lg:row-span-2 lg:row-start-1">
                @include('items.partials.claim-panel')
                @include('items.partials.incoming-claims')
            </aside>
            <div class="min-w-0 border-t border-line pt-5">
                @include('items.partials.comments')
                @include('items.partials.report-dialog')
            </div>
        </div>
        @include('items.partials.similar')
    </div>
@endsection
