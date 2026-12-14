@extends('layouts.app')
@section('title', 'Pengaduan')

@section('content')
    <div class="page max-w-4xl">
        <h1>Pengaduan</h1>
        <x-admin-nav />
        <nav class="my-5 flex flex-wrap gap-2" aria-label="Status pengaduan">
            @foreach (['' => 'Semua', 'pending' => 'Menunggu', 'reviewed' => 'Ditinjau', 'dismissed' => 'Ditutup tanpa tindakan'] as $value => $label)
                <a class="btn btn-sm {{ $status === $value ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('admin.reports.index', ['status' => $value ?: null]) }}" @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        @forelse ($reports as $report)
            <article class="space-y-3 border-b border-line py-5" id="aduan-{{ $report->id }}">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-bold">{{ $report->reasonLabel() }}</span>
                    <x-status-badge :status="$report->status" />
                    @if ($report->item->is_taken_down)<span class="chip chip-lost">Laporan diturunkan</span>@endif
                </div>
                <h2><a href="{{ route('items.show', $report->item) }}" class="hover:underline">{{ $report->item->title }}</a></h2>
                <p class="hint">Pengaduan #{{ $report->id }} dari {{ $report->reporter->name }} · {{ $report->created_at->translatedFormat('j M Y, H:i') }}</p>
                @if ($report->details)<p class="whitespace-pre-line">{{ $report->details }}</p>@endif
                @if ($report->reviewer)
                    <p class="hint">Ditinjau oleh {{ $report->reviewer->name }} · {{ $report->reviewed_at->translatedFormat('j M Y, H:i') }}</p>
                @endif
                @if ($report->status === 'pending')
                    @php $retry = old('report_id') == $report->id; @endphp
                    <details @if ($retry) open @endif>
                        <summary class="btn btn-outline">Periksa pengaduan</summary>
                        <form class="panel mt-3 space-y-4" method="POST" action="{{ route('admin.reports.review', $report) }}" x-data="{ down: @js($retry && old('takedown')) }">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="report_id" value="{{ $report->id }}">
                            @unless ($report->item->is_taken_down)
                                <label class="flex min-h-11 items-center gap-3 font-bold"><input type="checkbox" name="takedown" value="1" x-model="down" class="size-5"> Turunkan laporan dari pencarian</label>
                                <div x-show="down" x-cloak>
                                    <label class="label" for="note-{{ $report->id }}">Mengapa laporan perlu diturunkan? (opsional)</label>
                                    <textarea id="note-{{ $report->id }}" class="field" name="note" rows="3" maxlength="500" :disabled="!down" @if($retry && $errors->has('note')) aria-invalid="true" aria-describedby="note-error" @endif>{{ $retry ? old('note') : '' }}</textarea>
                                    <p class="hint">Pembuat laporan bisa membaca alasan ini.</p>
                                    @if ($retry)<x-field-error name="note" />@endif
                                </div>
                            @endunless
                            <div class="flex flex-wrap gap-3">
                                <button class="btn btn-primary" name="action" value="reviewed" x-text="down ? 'Tinjau dan turunkan laporan' : 'Tandai sudah ditinjau'">Tandai sudah ditinjau</button>
                                <button class="btn btn-outline" name="action" value="dismissed" x-show="!down">Tutup tanpa tindakan</button>
                            </div>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <x-empty-state title="Tidak ada pengaduan yang cocok." />
        @endforelse
        <x-pagination :paginator="$reports" noun="pengaduan" />
    </div>
@endsection
