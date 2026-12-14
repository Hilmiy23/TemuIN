<div class="panel space-y-4">
    @php $lost = $item->isLost(); @endphp
    @if ($viewer && blank($viewer->whatsapp))
        <h2>Lengkapi profil</h2>
        <p>Tambahkan nomor WhatsApp untuk melanjutkan pengajuan.</p>
        <a class="btn btn-primary" href="{{ route('profile.edit') }}">Lengkapi profil</a>
    @elseif ($isOwner)
        <h2>Laporan Anda</h2>
        @php $waiting = $incomingClaims->where('status', 'pending')->count(); @endphp
        @if ($item->awaitingHandover())
            <a class="btn btn-primary w-full" href="#pengajuan-{{ $incomingClaims->firstWhere('status', 'approved')?->id }}">Atur serah terima</a>
        @elseif ($incomingClaims->isNotEmpty())
            <a class="btn btn-primary w-full" href="#klaim-masuk">{{ $waiting ? 'Periksa pengajuan ('.$waiting.')' : 'Lihat keputusan' }}</a>
        @elseif ($item->isOpen())
            <p>{{ $item->verification_question }}</p>
            <p class="text-muted">Belum ada pengajuan.</p>
        @endif
        <a class="btn btn-outline w-full" href="{{ route('items.edit', $item) }}">Ubah laporan</a>
        @unless ($waiting || $incomingClaims->contains('status', 'approved'))
            <form method="POST" action="{{ route('items.status', $item) }}">
                @csrf
                @method('PATCH')
                @include('items.partials.status')
            </form>
        @endunless
        @can('delete', $item)
            <form class="border-t border-line pt-2" method="POST" action="{{ route('items.destroy', $item) }}" data-confirm="Hapus laporan “{{ $item->title }}”? Laporan ini tidak bisa dipulihkan.">
                @csrf
                @method('DELETE')
                <button class="btn w-full text-lost hover:bg-lost-bg">Hapus laporan</button>
            </form>
        @endcan
    @elseif ($myClaim)
        <h2>{{ match ($myClaim->status) {
            'approved' => $lost ? 'Penemuan Anda diterima' : 'Klaim Anda disetujui',
            'rejected' => $lost ? 'Penemuan Anda ditolak' : 'Klaim Anda ditolak',
            'cancelled' => 'Serah terima dibatalkan',
            default => $lost ? 'Menunggu keputusan pemilik' : 'Menunggu keputusan penemu',
        } }}</h2>
        <p class="text-sm text-muted">Diajukan {{ $myClaim->created_at->translatedFormat('j F Y, H:i') }}</p>
        <p class="font-bold">{{ $item->verification_question }}</p>
        <p class="whitespace-pre-line">{{ $myClaim->answer }}</p>
        @if ($myClaim->proofPhotoUrl())<a class="link" href="{{ $myClaim->proofPhotoUrl() }}">Lihat foto bukti</a>@endif
        @include('items.partials.decision', ['claim' => $myClaim])
        @if (in_array($myClaim->status, ['rejected', 'cancelled'], true))
            <p>Setiap akun hanya bisa mengirim satu pengajuan per laporan.</p>
            <a class="btn btn-outline" href="{{ route('home', ['type' => $item->type]) }}">Cari laporan lain</a>
        @endif
    @elseif ($item->is_taken_down)
        <h2>Laporan diturunkan</h2>
        <a class="link" href="{{ route('admin.items.index', ['takedown' => 1]) }}">Kelola laporan</a>
    @elseif (! $item->isOpen())
        <h2>{{ $item->awaitingHandover() ? 'Menunggu serah terima' : ($item->status === 'resolved' ? 'Laporan selesai' : 'Laporan ditutup') }}</h2>
        <p>Laporan ini sudah tidak menerima pengajuan.</p>
        <a class="link" href="{{ route('home') }}">Cari barang lain</a>
    @elseif ($canClaim || ! $viewer)
        @if ($item->status === 'in_verification')
            <p class="w-fit rounded bg-gold px-2 py-1 text-sm font-bold">Ada pengajuan yang sedang diperiksa</p>
        @endif
        <h2>{{ $lost ? 'Anda menemukan barang ini?' : 'Ini barang Anda?' }}</h2>
        @if ($lost)
            <p>Jawab pertanyaan pemilik dan unggah foto barang. Jika Anda hanya melihatnya, <a class="font-bold text-found underline" href="#komentar">tulis komentar</a>.</p>
        @else
            <p>@if ($item->status === 'in_verification')Anda masih bisa mengajukan klaim. @endif Penemu akan memeriksa jawaban Anda.</p>
        @endif
        <p class="font-bold">{{ $item->verification_question }}</p>
        @guest
            <a class="btn btn-primary w-full" href="{{ route('login', ['item' => $item, 'action' => 'klaim'] + $search) }}">{{ $lost ? 'Saya menemukan barang ini' : 'Ini barang saya' }}</a>
            <p class="hint">Masuk untuk mengirim jawaban.</p>
        @else
            <form method="POST" action="{{ route('claims.store', $item) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="label" for="answer">Jawaban Anda</label>
                    <textarea id="answer" name="answer" class="field" rows="4" minlength="15" maxlength="2000" required aria-describedby="answer-hint @error('answer') answer-error @enderror" @error('answer') aria-invalid="true" @enderror>{{ old('answer') }}</textarea>
                    <p class="hint" id="answer-hint">Tulis sedikitnya 15 karakter. Jawaban Anda tidak tampil di komentar.</p>
                    <x-field-error name="answer" />
                </div>
                <x-photo-picker name="proof_photo" label="Foto bukti" :required="$lost" />
                <p class="text-sm">Periksa kembali jawaban Anda. Setiap akun hanya bisa mengirim satu pengajuan per laporan.</p>
                <button class="btn btn-primary w-full">{{ $lost ? 'Kirim bukti penemuan' : 'Ajukan klaim' }}</button>
            </form>
        @endguest
        <p class="hint">Setelah disetujui, Anda dan {{ $lost ? 'pemilik' : 'penemu' }} bisa saling menghubungi lewat WhatsApp sampai serah terima selesai atau dibatalkan.</p>
    @endif
</div>
