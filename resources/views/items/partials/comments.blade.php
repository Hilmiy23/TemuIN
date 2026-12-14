<section id="komentar">
    <h2>Komentar ({{ $item->comments->count() }})</h2>
    @unless ($item->is_taken_down)
        <p id="public-comment" class="hint">Semua orang bisa membaca komentar. Jangan tulis nomor telepon atau jawaban verifikasi di sini.</p>
        @auth
            <form class="mt-3" method="POST" action="{{ route('comments.store', $item) }}">
                @csrf
                <label class="label" for="body">Tulis komentar</label>
                <textarea class="field" id="body" name="body" rows="3" minlength="3" maxlength="1000" required aria-describedby="public-comment @error('body') body-error @enderror" @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                <x-field-error name="body" />
                <button class="btn btn-outline mt-2">Kirim komentar</button>
            </form>
        @else
            <a class="link" href="{{ route('login', ['item' => $item, 'action' => 'komentar'] + $search) }}">Masuk untuk berkomentar</a>
        @endauth
    @endunless
    @foreach ($item->comments as $comment)
        <div class="mt-4 flex gap-3">
            <x-avatar :user="$comment->user" size="sm" />
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm"><strong>{{ $comment->user?->name }}</strong> <time class="text-muted" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->diffForHumans() }}</time></p>
                    @if ($viewer?->isAdmin())
                        <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}" class="-my-2 shrink-0" data-confirm="Hapus komentar dari {{ $comment->user?->name }}?">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm text-lost hover:bg-lost-bg">Hapus<span class="sr-only"> komentar dari {{ $comment->user?->name }}</span></button>
                        </form>
                    @endif
                </div>
                <p class="mt-1 whitespace-pre-line">{{ $comment->body }}</p>
            </div>
        </div>
    @endforeach
</section>
