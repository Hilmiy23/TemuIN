@if ($similarItems->isNotEmpty())
    <section class="mt-10 border-t border-line pt-6">
        <h2>{{ $item->isLost() ? 'Temuan yang mungkin cocok' : 'Laporan kehilangan yang mungkin cocok' }}</h2>
        <div class="reports">
            @foreach ($similarItems as $match)<x-item-card :item="$match" :search="$search" />@endforeach
        </div>
        <a class="link mt-2" href="{{ route('home', ['type' => $item->isLost() ? 'found' : 'lost', 'category' => $item->category_id]) }}">Lihat {{ $item->isLost() ? 'temuan' : 'kehilangan' }} dalam kategori ini</a>
    </section>
@endif
