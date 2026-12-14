@php
    $links = [
        ['route' => 'admin.dashboard', 'label' => 'Ringkasan', 'active' => request()->routeIs('admin.dashboard')],
        ['route' => 'admin.items.index', 'label' => 'Laporan', 'active' => request()->routeIs('admin.items.*')],
        ['route' => 'admin.reports.index', 'label' => 'Pengaduan', 'active' => request()->routeIs('admin.reports.*')],
        ['route' => 'admin.categories.index', 'label' => 'Kategori', 'active' => request()->routeIs('admin.categories.*')],
        ['route' => 'admin.locations.index', 'label' => 'Lokasi', 'active' => request()->routeIs('admin.locations.*')],
    ];
@endphp

<nav class="tabs mt-4" aria-label="Pengelolaan">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @if ($link['active']) aria-current="page" @endif
        >
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
