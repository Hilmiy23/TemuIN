@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="container-page py-8 sm:py-10">
        <div class="mx-auto max-w-2xl">
            <x-page-header title="Notifikasi">
                @if ($unreadCount)
                    <form method="POST" action="{{ route('notifications.read_all') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-sm">Tandai semua dibaca</button>
                    </form>
                @endif
            </x-page-header>

            <div class="mt-6">
                @if ($notifications->isEmpty())
                    <x-empty-state title="Belum ada notifikasi" description="Kabar tentang laporan, pengajuan, dan komentar Anda akan muncul di sini." />
                @else
                    <div class="divide-y divide-line overflow-hidden rounded-md border border-line bg-card">
                        @foreach ($notifications as $notification)
                            @php $isNew = $notification->unread(); @endphp
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="flex w-full items-start gap-3 px-4 py-4 text-left motion-safe:transition-colors hover:bg-paper focus-visible:-outline-offset-4 {{ $isNew ? 'bg-amber-bg/30' : '' }}">
                                    <span class="mt-1 hidden size-8 shrink-0 place-items-center rounded-full sm:grid {{ $isNew ? 'bg-ink text-paper' : 'bg-paper text-muted ring-1 ring-line' }}">
                                        <svg viewBox="0 0 20 20" fill="none" class="h-4 w-4" aria-hidden="true"><path d="M15 7a5 5 0 1 0-10 0c0 5-2.5 6-2.5 6h15S15 12 15 7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/><path d="M11.5 16.5a1.6 1.6 0 0 1-3 0" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-ink">{{ $notification->data['title'] ?? 'Notifikasi' }}</span>
                                            @if ($isNew)
                                                <span class="rounded bg-gold px-1.5 py-0.5 text-xs font-bold">Belum dibaca</span>
                                            @endif
                                        </span>
                                        <span class="mt-0.5 block text-sm leading-relaxed text-muted">{{ $notification->data['message'] ?? '' }}</span>
                                        <span class="mono mt-1 block text-sm text-muted">{{ $notification->created_at?->diffForHumans() }}</span>
                                    </span>
                                    <svg viewBox="0 0 20 20" fill="none" class="mt-2 h-4 w-4 shrink-0 text-muted-soft" aria-hidden="true"><path d="m8 5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </form>
                        @endforeach
                    </div>

                @endif
                <x-pagination :paginator="$notifications" noun="notifikasi" />
            </div>
        </div>
    </div>
@endsection
