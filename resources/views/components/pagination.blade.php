@props(['paginator', 'noun' => 'laporan'])
@if ($paginator->currentPage() > $paginator->lastPage())
    <a class="link mt-4" href="{{ $paginator->url(1) }}">Kembali ke halaman pertama</a>
@elseif ($paginator->hasPages())
    <nav aria-label="Halaman {{ $noun }}" class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm">
        <p>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ $paginator->total() }} {{ $noun }}</p>
        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->previousPageUrl())<a class="btn btn-outline btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">←</a>@endif
            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                <a href="{{ $url }}" class="btn btn-sm min-w-11 {{ $page === $paginator->currentPage() ? 'btn-primary' : 'btn-ghost' }}" @if($page === $paginator->currentPage()) aria-current="page" @endif>{{ $page }}</a>
            @endforeach
            @if ($paginator->nextPageUrl())<a class="btn btn-outline btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">→</a>@endif
        </div>
    </nav>
@endif
