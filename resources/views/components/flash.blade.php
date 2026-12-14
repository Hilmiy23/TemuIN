@if (session('status'))
    <div class="container-page my-4" x-data="{ show: true }" x-show="show" role="status">
        <div class="flex items-start gap-3 rounded-md border border-found-line bg-found-bg px-4 py-3 text-sm text-found">
            <svg viewBox="0 0 20 20" fill="none" class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true"><path d="m4 10.5 4 4 8-9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <p class="flex-1 leading-relaxed">{{ session('status') }}</p>
            <button type="button" @click="show = false" class="-my-3 grid size-11 shrink-0 place-items-center" aria-label="Tutup pesan">
                <svg viewBox="0 0 20 20" fill="none" class="h-4 w-4" aria-hidden="true"><path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
        </div>
    </div>
@endif
