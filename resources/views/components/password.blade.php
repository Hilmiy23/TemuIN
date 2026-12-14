@props(['id', 'label'])
<div class="relative" x-data="{ visible: false }" @pageshow.window="visible = false" @reset.window="visible = false">
    <input id="{{ $id }}" type="password" :type="visible ? 'text' : 'password'" {{ $attributes->class(['field pr-14']) }}>
    <button type="button" x-cloak class="absolute inset-y-0 right-0.5 my-auto grid size-11 place-items-center rounded-lg text-muted hover:bg-found-bg hover:text-found active:bg-slate-bg"
            @click="visible = !visible" aria-controls="{{ $id }}" :aria-label="(visible ? 'Sembunyikan ' : 'Tampilkan ') + @js(mb_strtolower($label))">
        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 12c2.4-4.3 5.7-6.5 10-6.5s7.6 2.2 10 6.5c-2.4 4.3-5.7 6.5-10 6.5S4.4 16.3 2 12Z" />
            <circle cx="12" cy="12" r="3" />
            <path x-show="visible" d="M3 3l18 18" />
        </svg>
    </button>
</div>
