@extends('layouts.app')
@section('title', 'Ringkasan admin')

@section('content')
    <div class="container-page pt-8">
        <h1>Ringkasan admin</h1>
        <x-admin-nav />
        <dl class="my-6 grid grid-cols-2 gap-4 rounded-xl bg-paper p-5 sm:grid-cols-3 lg:grid-cols-6">
            @foreach (['items' => 'Total laporan', 'open' => 'Laporan aktif', 'resolved' => 'Selesai', 'users' => 'Pengguna', 'pending_claims' => 'Pengajuan menunggu', 'pending_reports' => 'Pengaduan baru'] as $key => $label)
                <div>
                    <dt class="text-sm font-medium text-muted">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-extrabold text-found">{{ $stats[$key] }}</dd>
                    @if ($key === 'resolved')
                        <dd class="hint">{{ $stats['returned'] }} barang kembali lewat pengajuan</dd>
                    @endif
                </div>
            @endforeach
        </dl>
        <div class="grid gap-8 lg:grid-cols-[2fr_3fr] lg:gap-12">
            <section>
                <h2>Pengaduan yang perlu diperiksa</h2>
                @forelse ($pendingReports as $report)
                    <article class="border-b border-line py-4">
                        <p class="text-sm text-muted">{{ $report->reasonLabel() }} · {{ $report->reporter->name }}</p>
                        <a class="link" href="{{ route('admin.reports.index', ['status' => 'pending']) }}#aduan-{{ $report->id }}">{{ $report->item->title }}</a>
                    </article>
                @empty
                    <p class="mt-4 text-muted">Tidak ada pengaduan baru.</p>
                @endforelse
                <a class="btn btn-outline mt-5" href="{{ route('admin.reports.index') }}">Semua pengaduan</a>
            </section>
            <section>
                <h2>Laporan terbaru</h2>
                @forelse ($recentItems as $item)
                    <div class="flex flex-wrap items-center gap-3 border-b border-line py-4">
                        <x-item-photo :item="$item" class="size-14 rounded-lg" />
                        <div class="min-w-0 flex-1 basis-48">
                            <a class="font-bold hover:underline" href="{{ route('items.show', $item) }}">{{ $item->title }}</a>
                            <p class="hint">{{ $item->ticketCode() }} · {{ $item->user->name }}</p>
                        </div>
                        <x-status-badge :status="$item->status" />
                        @if ($item->is_taken_down)<span class="chip chip-lost">Diturunkan</span>@endif
                    </div>
                @empty
                    <p class="mt-4 text-muted">Belum ada laporan.</p>
                @endforelse
                <a class="btn btn-outline mt-5" href="{{ route('admin.items.index') }}">Semua laporan</a>
            </section>
        </div>
    </div>
@endsection
