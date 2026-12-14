@props(['item'])
<article class="flex gap-3 border-b border-line py-5 sm:gap-5">
    @unless ($item->is_taken_down)<x-item-photo :item="$item" class="size-16 shrink-0 rounded-lg sm:size-24" />@endunless
    <div class="min-w-0 flex-1 space-y-2.5">
        <h3 class="text-base tracking-tight sm:text-lg">{{ $item->title }}</h3>
        @if ($item->is_taken_down)
            <p class="font-semibold text-lost">Diturunkan oleh admin</p>
        @else
            <p class="place"><x-pin />{{ $item->location->name }} · {{ $item->incident_date->translatedFormat('j M Y') }}</p>
        @endif
        {{ $slot }}
    </div>
</article>
