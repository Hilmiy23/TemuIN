@props(['title', 'name', 'resource', 'entries'])
<div class="page max-w-4xl">
    <x-page-header :title="$title">
        <a href="{{ route('admin.'.$resource.'.create') }}" class="btn btn-primary">Tambah {{ $name }}</a>
    </x-page-header>
    <x-admin-nav />
    {{ $slot }}
    <ul class="divide-y divide-line">
        @forelse ($entries as $entry)
            <li class="flex flex-wrap items-center gap-x-6 gap-y-2 py-4">
                <div class="min-w-0 flex-1 basis-48">
                    <h2 class="text-base tracking-normal">{{ $entry->name }}</h2>
                    <p class="hint">@isset ($entry->code){{ $entry->code }} · @endisset{{ $entry->items_count }} laporan</p>
                </div>
                <div class="flex gap-2">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.'.$resource.'.edit', $entry) }}">Ubah<span class="sr-only"> {{ $entry->name }}</span></a>
                    @unless ($entry->items_count)
                        <form method="POST" action="{{ route('admin.'.$resource.'.destroy', $entry) }}" data-confirm="Hapus {{ $name }} “{{ $entry->name }}”?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm text-lost hover:bg-lost-bg">Hapus<span class="sr-only"> {{ $entry->name }}</span></button>
                        </form>
                    @endunless
                </div>
            </li>
        @empty
            <li class="py-5 text-muted">Belum ada {{ $name }}.</li>
        @endforelse
    </ul>
    <p class="hint">Anda bisa menghapus {{ $name }} yang sudah tidak dipakai di laporan mana pun.</p>
</div>
