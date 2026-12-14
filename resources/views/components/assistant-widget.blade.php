<button type="button" aria-label="Tanya asisten TemuIN" aria-haspopup="dialog" aria-controls="assistant-dialog"
        x-data class="assistant-launcher fixed z-40 grid size-14 place-items-center rounded-full bg-found text-white shadow-lg transition-colors hover:bg-[#003f39]"
        @click="$dispatch('ask-assistant')">
    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5 8 8 0 0 1-3.2-.67L4 20l1.67-4.3A7.5 7.5 0 1 1 20 11.5Z"/>
        <path d="M8.5 11.5h.01M12.5 11.5h.01M16.5 11.5h.01"/>
    </svg>
</button>

<dialog id="assistant-dialog" x-data="assistantWidget" @ask-assistant.window="$el.showModal()" data-endpoint="{{ route('assistant.chat') }}"
        aria-labelledby="assistant-title" aria-describedby="assistant-description" class="max-h-[90dvh] w-[min(92vw,30rem)] overflow-y-auto rounded-xl bg-white p-4 shadow-xl sm:p-6">
    <div class="flex items-center justify-between gap-3">
        <h2 id="assistant-title">Asisten TemuIN</h2>
        <button type="button" class="btn btn-ghost btn-sm" @click="$root.close()">Tutup</button>
    </div>
    <p id="assistant-description" class="hint">Saya bisa membantu mencari barang dan menjelaskan cara membuat laporan atau mengajukan klaim. Buka <a class="font-bold underline" href="{{ route('home') }}">Cari barang</a> untuk memeriksa semua laporan aktif.</p>
    <div class="my-4 max-h-[40dvh] space-y-3 overflow-y-auto p-1" x-ref="list" role="log" aria-label="Percakapan">
        <div x-show="!messages.length" class="space-y-2">
            <p>Perlu bantuan membuat laporan atau mengajukan klaim?</p>
            <template x-for="text in quickPrompts">
                <button class="btn btn-outline btn-sm" @click="send(text)" x-text="text"></button>
            </template>
        </div>
        <template x-for="message in messages">
            <p class="rounded-lg p-3 text-sm whitespace-pre-line" :class="message.role === 'user' ? 'ml-4 bg-found text-white' : 'mr-4 bg-paper'" x-text="message.content"></p>
        </template>
        <p x-show="loading" role="status">Menunggu jawaban…</p>
        <div x-show="error" role="alert">
            <p x-text="error"></p>
            <button class="link" @click="retry()">Coba lagi</button>
        </div>
    </div>
    <form @submit.prevent="send()" class="flex items-center gap-2">
        <label class="sr-only" for="question">Pertanyaan Anda</label>
        <input class="field min-w-0 flex-1" id="question" x-model="input" x-ref="input" placeholder="Tulis pertanyaan" required minlength="2" maxlength="500" autofocus>
        <button class="btn btn-primary shrink-0" :disabled="loading || input.trim().length < 2">Kirim</button>
    </form>
    <div class="mt-2 flex flex-wrap justify-between gap-2">
        <a class="link" href="{{ route('pages.guide') }}">Buka Panduan</a>
        <button class="btn btn-ghost btn-sm" x-show="messages.length" :disabled="loading" @click="reset()">Hapus percakapan</button>
    </div>
</dialog>
