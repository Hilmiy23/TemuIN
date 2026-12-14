@props(['item', 'search' => [], 'loading' => 'lazy'])
<a class="report" href="{{ route('items.show', [$item] + $search) }}">
    <x-item-photo :item="$item" :loading="$loading" class="report-photo" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center justify-between gap-x-2">
            <x-type-badge :item="$item" />
            <time datetime="{{ $item->incident_date->toDateString() }}" class="mono text-sm text-muted">{{ $item->incident_date->translatedFormat('j M Y') }}</time>
        </div>
        <h3>{{ $item->title }}</h3>
        <p class="place"><x-pin />{{ $item->location->name }}</p>
        @if ($item->status === 'in_verification')
            <p class="mt-2 text-sm font-semibold text-amber">Ada pengajuan yang sedang diperiksa</p>
        @endif
    </div>
</a>
