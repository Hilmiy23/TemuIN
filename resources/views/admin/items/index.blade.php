@extends('layouts.app')
@section('title', 'Kelola laporan')

@section('content')
    <div class="container-page pt-8">
        <h1>Kelola laporan</h1>
        <x-admin-nav />
        <form method="GET" action="{{ route('admin.items.index') }}" class="my-5 flex flex-wrap items-end gap-4 rounded-xl bg-paper p-4">
            <div class="min-w-0 flex-1 basis-60">
                <label for="q" class="label">Cari laporan</label>
                <input class="field" type="search" name="q" id="q" value="{{ $filters['q'] }}" placeholder="Nama atau ciri barang">
            </div>
            <div class="max-w-full max-sm:w-full">
                <label class="label" for="status">Status</label>
                <select class="field" id="status" name="status">
                    @foreach (['' => 'Semua status', 'active' => 'Aktif', 'awaiting_handover' => 'Menunggu serah terima', 'resolved' => 'Sudah ditemukan atau selesai', 'closed' => 'Ditutup'] as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex min-h-12 items-center gap-2 text-sm font-semibold">
                <input type="checkbox" name="takedown" value="1" class="size-5" @checked($filters['takedown'] === '1')> Hanya yang diturunkan
            </label>
            <button class="btn btn-primary min-h-12">Terapkan</button>
            @if (array_filter($filters, 'filled'))<a class="link" href="{{ route('admin.items.index') }}">Hapus filter</a>@endif
        </form>
        @if ($items->isEmpty())
            <x-empty-state title="Tidak ada laporan yang cocok." />
        @else
            <table class="w-full table-fixed text-left max-lg:block">
                <caption class="sr-only">Daftar laporan barang</caption>
                <thead class="border-b border-line text-sm text-muted max-lg:sr-only">
                    <tr>
                        <th scope="col" class="pb-3">Barang dan lokasi</th>
                        <th scope="col" class="w-60 pb-3">Status laporan</th>
                        <th scope="col" class="w-72 pb-3 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="max-lg:block">
                    @foreach ($items as $item)
                        <tr class="border-b border-line align-top max-lg:grid max-lg:gap-3 max-lg:py-5">
                            <td class="lg:py-5 lg:pr-6">
                                <div class="flex items-start gap-3">
                                    <x-item-photo :item="$item" class="size-16 shrink-0 rounded-lg" />
                                    <div>
                                        <p class="mb-1 text-sm text-muted"><x-type-badge :item="$item" /> · {{ $item->ticketCode() }}</p>
                                        <h2 class="text-lg tracking-tight"><a class="hover:underline" href="{{ route('items.show', $item) }}">{{ $item->title }}</a></h2>
                                        <p class="hint">{{ $item->user->name }} · {{ $item->location->name }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="lg:py-5 lg:pr-4">
                                <div class="flex flex-wrap gap-2">
                                    <x-status-badge :status="$item->status" />
                                    @if ($item->is_taken_down)<span class="chip chip-lost">Diturunkan</span>@endif
                                </div>
                                <p class="hint">{{ $item->claims_count }} pengajuan · {{ $item->reports_count }} pengaduan</p>
                                @if ($item->is_taken_down)<p class="mt-2 text-sm text-lost">{{ $item->takedown_reason }}</p>@endif
                            </td>
                            <td class="lg:py-5">
                                @include('admin.items.actions')
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <x-pagination :paginator="$items" />
    </div>
@endsection
