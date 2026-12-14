<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#005850">
    <title>@yield('title', $title ?? 'Barang hilang dan temuan') · TemuIN</title>
    <meta name="description" content="@yield('meta_description', 'Cari barang yang tertinggal di Kampus 1 UNESA Ketintang, laporkan temuan, atau ajukan klaim kepada penemu.')">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-full flex-col antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-white focus:p-4">Langsung ke isi halaman</a>
    @php
        $navUser = auth()->user();
        $unread = $unreadCount ?? $navUser?->unreadNotifications()->count();
        $links = ['home' => 'Cari barang', 'pages.guide' => 'Panduan'];
        if ($navUser) $links['dashboard'] = 'Aktivitas saya';
    @endphp
    <header class="border-b border-line">
        <div class="container-page flex min-h-[3.875rem] items-center gap-2 lg:min-h-18 lg:gap-7">
            <a class="brand lg:mr-4" href="{{ route('home') }}">Temu<span>IN</span></a>
            <nav class="hidden gap-8 lg:flex" aria-label="Navigasi utama">
                @foreach ($links as $route => $name)
                    <a class="nav-link" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $name }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-1 lg:gap-5">
                @auth
                    <a class="nav-link relative min-w-10 justify-center" href="{{ route('notifications.index') }}" aria-label="Notifikasi, {{ $unread }} belum dibaca">
                        <svg viewBox="0 0 24 24" class="size-5 lg:hidden" stroke="currentColor" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 5-2 6-2 8h16c0-2-2-3-2-8M10 20q2 3 4 0"/></svg>
                        <span class="hidden lg:block">Notifikasi</span>
                        @if ($unread)<span class="absolute top-0 right-0 rounded-full bg-gold px-1 text-xs text-ink lg:static lg:ml-1.5 lg:px-2 lg:py-1">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                    </a>
                @else
                    <a class="nav-link hidden lg:flex" href="{{ route('login') }}">Masuk</a>
                @endauth
                @hasSection('cancel')
                    <a class="btn btn-outline max-lg:px-3 max-lg:text-sm" href="@yield('cancel')">Batal</a>
                @else
                    <a class="btn btn-outline max-lg:px-2.5 max-lg:text-sm" href="{{ route('items.create') }}">Buat laporan</a>
                @endif
                <details class="relative {{ $navUser ? '' : 'lg:hidden' }}" data-menu>
                    <summary class="grid size-11 place-items-center rounded-lg hover:bg-paper" aria-label="Menu {{ $navUser ? 'akun' : 'utama' }}">
                        @auth <span class="hidden lg:block"><x-avatar :user="$navUser" /></span> @endauth
                        <svg viewBox="0 0 24 24" class="size-5 lg:hidden" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                    </summary>
                    <nav class="menu" aria-label="Menu lainnya">
                        <div class="lg:hidden">
                            @foreach ($links as $route => $name)<a href="{{ route($route) }}">{{ $name }}</a>@endforeach
                        </div>
                        <a href="{{ route('pages.about') }}">Tentang TemuIN</a>
                        @auth
                            <a href="{{ route('profile.edit') }}">Profil saya</a>
                            @if ($navUser->isAdmin())<a href="{{ route('admin.dashboard') }}">Pengelolaan</a>@endif
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="text-lost">Keluar</button></form>
                        @else
                            <a href="{{ route('login') }}">Masuk</a>
                        @endauth
                    </nav>
                </details>
            </div>
        </div>
    </header>
    <x-flash />
    <main id="konten" tabindex="-1" class="flex-1 pb-16 focus:outline-none sm:pb-0">@yield('content')</main>
    <footer class="mt-14 border-t border-line bg-paper">
        <div class="container-page flex flex-wrap items-center justify-between gap-5 py-7 pb-24 sm:pb-7">
            <div class="max-w-sm">
                <a class="brand" href="{{ route('home') }}">Temu<span>IN</span></a>
                <p class="mt-2 text-sm text-muted">Barang hilang dan temuan di Kampus 1 Ketintang, Universitas Negeri Surabaya.</p>
            </div>
            <nav class="flex flex-wrap items-center gap-x-6" aria-label="Bantuan">
                <a class="nav-link" href="{{ route('pages.about') }}">Tentang TemuIN</a>
                <a class="nav-link" href="{{ route('pages.guide') }}">Panduan</a>
                <button class="btn btn-outline" type="button" x-data @click="$dispatch('ask-assistant')" aria-haspopup="dialog" aria-controls="assistant-dialog">Tanya asisten</button>
            </nav>
        </div>
    </footer>
    <x-assistant-widget />
    @stack('scripts')
</body>
</html>
