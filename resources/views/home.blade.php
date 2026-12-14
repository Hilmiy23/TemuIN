@extends('layouts.app')
@section('title', 'Barang hilang dan temuan UNESA Ketintang')

@section('content')
    @php
        $query = array_filter($filters, 'filled');
        $search = $query + ($items->currentPage() > 1 ? ['page' => $items->currentPage()] : []);
        $statuses = ['open' => 'Terbuka', 'in_verification' => 'Dalam verifikasi'];
        $active = array_filter([
            'category' => $categories->find($filters['category'])?->name,
            'location' => $locations->find($filters['location'])?->name,
            'status' => $statuses[$filters['status']] ?? null,
            'sort' => $filters['sort'] ? 'Lebih dulu dilaporkan' : null,
        ], 'filled');
    @endphp
    <form method="GET" action="{{ route('home') }}" role="search" x-data="catalog">
        <div class="bg-found py-[1.375rem] sm:py-8">
            <div class="container-page">
                <h1 class="mb-3.5 text-[clamp(1.45rem,6vw,1.625rem)] tracking-[-.045em] text-white sm:mb-5 sm:text-[2.375rem]">Cari barang di UNESA Ketintang</h1>
                <div class="search-bar">
                    <svg class="size-5 shrink-0 text-muted max-[23rem]:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                    <label for="q" class="sr-only">Nama, ciri barang, atau lokasi</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] }}" placeholder="Barang atau lokasi" class="h-11 flex-1 rounded placeholder:text-muted" enterkeyhint="search">
                    <button class="btn min-w-16 border-line-strong bg-gold px-3 text-ink hover:bg-[#ffce24] sm:min-w-21" x-ref="search">Cari</button>
                </div>
            </div>
        </div>
        @if ($filters['type'])<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
        <div class="container-page sm:pt-4" @keydown.escape="cancel()">
            <div class="tabs">
                @foreach (['' => 'Semua', 'found' => 'Temuan', 'lost' => 'Hilang'] as $type => $label)
                    <a href="{{ route('home', array_merge($query, ['type' => $type ?: null])) }}" @if ($type === $filters['type']) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
                <button type="button" x-cloak x-ref="toggle" @click="open ? cancel() : open = true" :aria-expanded="open" aria-controls="filters" class="ml-auto flex items-center gap-2 text-sm font-bold sm:text-[.9375rem]">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 20 20" aria-hidden="true"><path d="M1 6h5m4 0h9M1 14h10m4 0h4"/><circle cx="8" cy="6" r="2"/><circle cx="13" cy="14" r="2"/></svg>
                    Filter{{ $active ? ' ('.count($active).')' : '' }}
                </button>
            </div>
            <div id="filters" x-ref="filters" x-show="open" class="mt-4 grid items-end gap-4 rounded-xl bg-paper p-4 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
                <div class="location" x-ref="location">
                    <span class="hidden text-muted lg:block"><x-pin /></span>
                    <label class="label" for="location">Lokasi</label>
                    <select class="field" id="location" name="location">
                        <option value="">Semua lokasi</option>
                        @foreach ($locations as $location)<option value="{{ $location->id }}" @selected($filters['location'] === $location->id)>{{ $location->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="category">Kategori</label>
                    <select id="category" name="category" class="field">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="status">Status</label>
                    <select id="status" name="status" class="field">
                        <option value="">Semua status aktif</option>
                        @foreach ($statuses as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="sort">Urutan laporan</label>
                    <select id="sort" name="sort" class="field">
                        <option value="">Baru dilaporkan</option>
                        <option value="oldest" @selected($filters['sort'] === 'oldest')>Lebih dulu dilaporkan</option>
                    </select>
                </div>
                <button class="btn btn-primary min-h-12">Terapkan filter</button>
            </div>
            @if ($active)
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($active as $key => $text)
                        <a class="btn btn-sm bg-found-bg text-found" href="{{ route('home', Arr::except($query, $key)) }}" aria-label="Hapus filter {{ $text }}">{{ $text }} <span aria-hidden="true">×</span></a>
                    @endforeach
                    @if (count($active) > 1)<a class="link" href="{{ route('home', Arr::only($query, ['q', 'type'])) }}">Hapus filter</a>@endif
                </div>
            @endif
        </div>
    </form>
    <section class="container-page mt-5 sm:mt-6" aria-labelledby="results">
        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <h2 id="results">
                @if ($items->isEmpty() && filled($filters['q']))Belum ada laporan untuk “{{ $filters['q'] }}”
                @elseif ($items->isEmpty()){{ $query ? 'Belum ada laporan yang cocok' : 'Belum ada laporan aktif' }}
                @elseif (filled($filters['q'])){{ $items->total() }} laporan untuk “{{ $filters['q'] }}”
                @else{{ $items->total() }} laporan aktif @endif
            </h2>
            @if ($query)<a href="{{ route('home') }}" class="link text-sm">Tampilkan semua laporan aktif</a>
            @else<span class="text-sm text-muted">Baru dilaporkan</span>@endif
        </div>
        <div class="reports">
            @forelse ($items as $item)
                <x-item-card :item="$item" :search="$search" :loading="$loop->index < 4 ? 'eager' : 'lazy'" />
            @empty
                <div class="my-4">
                    <p class="text-muted">{{ $query ? 'Coba kata lain atau hapus filter. Gunakan pilihan lokasi untuk mencari gedung atau ruangan.' : 'Anda bisa membuat laporan jika kehilangan atau menemukan barang.' }}</p>
                    <a class="btn btn-primary mt-5" href="{{ route('items.create') }}">Buat laporan</a>
                </div>
            @endforelse
        </div>
        <x-pagination :paginator="$items" />
    </section>
@endsection
