@extends('layouts.app')
@section('title', 'Aktivitas saya')

@section('content')
    <div class="page max-w-[55rem]">
        <h1>Aktivitas saya</h1>
        <nav class="tabs mt-4 max-sm:grid max-sm:grid-cols-3 max-sm:gap-x-1 max-sm:text-center" aria-label="Aktivitas saya">
            @foreach (['laporan' => 'Laporan saya', 'masuk' => 'Pengajuan masuk', 'klaim' => 'Pengajuan saya'] as $key => $label)
                <a href="{{ route('dashboard', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }}
                    @if ($counts[$key])<span class="ml-1.5 rounded bg-paper px-1.5 py-0.5 text-sm {{ $key !== 'masuk' ? 'hidden sm:block' : '' }}">{{ $counts[$key] }}</span>@endif
                </a>
            @endforeach
        </nav>
        @if ($tab === 'laporan')
            @forelse ($myItems as $item)
                <x-activity-row :item="$item">
                    <div class="flex flex-wrap items-center gap-3">
                        <x-type-badge :item="$item" />
                        <x-status-badge :status="$item->status" />
                        <span class="text-sm">{{ $item->claims_count }} pengajuan</span>
                    </div>
                    @if ($item->is_taken_down && !auth()->user()->isAdmin())
                        <p class="text-sm">{{ $item->takedown_reason }}</p>
                    @else
                        <div class="flex flex-wrap gap-x-4 gap-y-2">
                            <a class="btn btn-outline" href="{{ route('items.show', $item) }}">Lihat laporan</a>
                            <a class="link" href="{{ route('items.edit', $item) }}">Ubah laporan</a>
                        </div>
                    @endif
                </x-activity-row>
            @empty
                <x-empty-state title="Anda belum membuat laporan.">
                    <a class="btn btn-primary mt-4" href="{{ route('items.create') }}">Buat laporan</a>
                </x-empty-state>
            @endforelse
        @elseif ($tab === 'masuk')
            @if ($pending->isNotEmpty())
                <p class="mt-5 rounded-xl bg-paper p-4">Jika Anda menyetujui satu pengajuan, pengajuan lain yang masih menunggu untuk barang yang sama akan ditolak.</p>
            @endif
            <h2 class="mt-6">Perlu diperiksa</h2>
            @forelse ($pending as $group)
                @php $item = $group->first()->item; @endphp
                <x-activity-row :item="$item">
                    <p class="text-sm">{{ $group->count() > 1 ? $group->count().' pengajuan' : 'Pengajuan dari '.$group->first()->claimant->name }}</p>
                    @unless ($item->is_taken_down)
                        <a class="btn btn-primary" href="{{ route('items.show', $item) }}#klaim-masuk">Periksa pengajuan</a>
                    @endunless
                </x-activity-row>
            @empty
                <p class="mt-3 text-muted">Belum ada pengajuan yang perlu Anda periksa.</p>
            @endforelse
            @if ($decided->isNotEmpty())<h2 class="mt-7">Sudah diputuskan</h2>@endif
            @foreach ($decided as $claim)
                <x-activity-row :item="$claim->item">
                    <p>Pengajuan dari {{ $claim->claimant->name }} <x-status-badge :status="$claim->handoverActive() ? 'awaiting_handover' : $claim->status" /></p>
                    @can('view', $claim->item)
                        <a class="btn btn-outline" href="{{ route('items.show', $claim->item) }}#pengajuan-{{ $claim->id }}">{{ $claim->handoverActive() ? 'Atur serah terima' : 'Lihat keputusan' }}</a>
                    @endcan
                </x-activity-row>
            @endforeach
        @else
            @forelse ($myClaims as $claim)
                <x-activity-row :item="$claim->item">
                    <p class="text-sm text-muted">Diajukan {{ $claim->created_at->translatedFormat('j M Y, H:i') }}</p>
                    <x-status-badge :status="$claim->handoverActive() ? 'awaiting_handover' : $claim->status" :label="$claim->isPending() ? ($claim->item->isLost() ? 'Menunggu keputusan pemilik' : 'Menunggu keputusan penemu') : null" />
                    @can('view', $claim->item)
                        @if ($claim->decision_note)<p>{{ $claim->decision_note }}</p>@endif
                        <div class="flex flex-wrap gap-3">
                            <a class="btn btn-outline" href="{{ route('items.show', $claim->item) }}#klaim">{{ $claim->handoverActive() ? 'Atur serah terima' : 'Lihat pengajuan' }}</a>
                            @if ($waUrl = $claim->contactFor(auth()->user())['wa_url'] ?? null)
                                <a class="btn btn-primary" href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp</a>
                            @endif
                        </div>
                    @endcan
                </x-activity-row>
            @empty
                <x-empty-state title="Belum ada pengajuan." description="Cari laporan yang sesuai dengan barang Anda.">
                    <a class="btn btn-primary mt-4" href="{{ route('home') }}">Cari barang</a>
                </x-empty-state>
            @endforelse
        @endif
    </div>
@endsection
