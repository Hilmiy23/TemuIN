@props(['title', 'description' => null])
<div class="panel my-5">
    <p class="text-lg font-bold">{{ $title }}</p>
    @if ($description)<p class="mt-2 text-muted">{{ $description }}</p>@endif
    {{ $slot }}
</div>
