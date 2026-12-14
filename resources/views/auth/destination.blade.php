@if (session('url.intended') === route('items.create'))
    <p class="mt-3 text-muted">Setelah masuk, Anda bisa melanjutkan ke formulir laporan.</p>
@elseif (session('report_prompt'))
    <p class="mt-3 text-muted">{{ session('report_prompt') }}</p>
@endif
