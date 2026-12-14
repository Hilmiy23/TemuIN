@props(['title', 'description' => null])
<div class="flex flex-wrap items-center justify-between gap-4">
    <div class="max-w-2xl">
        <h1>{{ $title }}</h1>
        @if ($description)<p class="mt-2 text-muted">{{ $description }}</p>@endif
    </div>
    {{ $slot }}
</div>
