<article class="min-w-0">
    <div class="flex items-center gap-4 border-b border-line pb-4 sm:gap-6 sm:pb-5">
        <x-item-photo :item="$item" detail />
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <x-type-badge :item="$item" />
                <time class="mono text-sm text-muted" datetime="{{ $item->incident_date->toDateString() }}">{{ $item->incident_date->translatedFormat('j M Y') }}</time>
                @unless ($item->isOpen())<x-status-badge :status="$item->status" />@endunless
            </div>
            <h1 class="my-2 text-[1.375rem] leading-tight sm:my-3 sm:text-[2rem]">{{ $item->title }}</h1>
            <p class="place"><x-pin />{{ $item->location->name }}</p>
        </div>
    </div>
    <h2 class="mt-4 text-base tracking-normal sm:mt-6">{{ $item->specific_location }}</h2>
    <p class="mt-2 leading-relaxed whitespace-pre-line">{{ $item->description }}</p>
    <p class="hint">{{ $item->category->name }} · {{ $item->user->name }} @unless($item->hasPhoto()) · Foto belum tersedia @endunless</p>
    @if ($item->updated_at?->gt($item->created_at))
        <p class="hint">Diperbarui <time datetime="{{ $item->updated_at->toIso8601String() }}">{{ $item->updated_at->translatedFormat('j M Y, H:i') }}</time></p>
    @endif
</article>
