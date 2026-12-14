@props(['item', 'detail' => false, 'loading' => 'lazy', 'alt' => ''])
@php $url = $item->photoUrl(); @endphp
@if ($url)
    @if ($detail)
        <a href="{{ $url }}" class="shrink-0 text-center text-sm font-bold text-found underline underline-offset-2" data-photo-link>
            <img src="{{ $url }}" alt="{{ $item->title }}" class="mb-1 size-20 rounded-lg object-cover sm:size-40" data-photo>
            Lihat foto
        </a>
    @else
        <img src="{{ $url }}" loading="{{ $loading }}" alt="{{ $alt }}" data-photo {{ $attributes->class(['object-cover']) }}>
    @endif
@endif
