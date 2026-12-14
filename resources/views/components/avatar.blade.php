@props(['user' => null, 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'h-7 w-7 text-[11px]',
        'md' => 'h-9 w-9 text-xs',
        'lg' => 'h-14 w-14 text-base',
    ];
    $class = $sizes[$size] ?? $sizes['md'];
    $url = $user?->avatarUrl();
    $initials = $user?->initials() ?? '?';
@endphp

@if ($url)
    <img src="{{ $url }}" alt="Foto profil {{ $user->name }}" class="{{ $class }} shrink-0 rounded-full border border-line object-cover">
@else
    <span class="{{ $class }} grid shrink-0 place-items-center rounded-full border border-line bg-slate-bg font-display font-semibold text-slate" aria-hidden="true">{{ $initials }}</span>
@endif
