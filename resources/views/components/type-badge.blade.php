@props(['item'])
<strong class="text-sm {{ $item->isLost() ? 'text-lost' : 'text-found' }}">{{ $item->typeLabel() }}</strong>
