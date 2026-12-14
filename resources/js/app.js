import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('catalog', () => ({
    open: false,
    init() {
        const desktop = matchMedia('(min-width: 64rem)');
        const positionLocation = () => {
            if (desktop.matches) this.$refs.search.before(this.$refs.location);
            else this.$refs.filters.prepend(this.$refs.location);
        };
        this.$nextTick(positionLocation);
        desktop.addEventListener('change', positionLocation);
    },
    cancel() {
        if (!this.open) return;
        for (const field of this.$refs.filters.querySelectorAll('select')) {
            field.value = field.querySelector('[selected]')?.value ?? '';
        }
        this.open = false;
        this.$refs.toggle.focus();
    },
}));

Alpine.data('photoPicker', () => ({
    preview: '',
    selected: false,
    select(file) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.selected = !!file;
        const tooLarge = file && file.size > Number(this.$root.dataset.maxBytes);
        const message = tooLarge ? this.$refs.error.dataset.sizeMessage : '';
        this.$refs.error.textContent = message;
        this.$refs.file.setCustomValidity(message);
        this.$refs.file.setAttribute('aria-invalid', String(!!message));
        this.preview = file && !tooLarge ? URL.createObjectURL(file) : '';
    },
    clear() {
        this.select(null);
        this.$refs.file.value = '';
        this.$refs.file.focus();
    },
}));

Alpine.data('assistantWidget', () => ({
    input: '',
    messages: [],
    loading: false,
    error: '',
    lastMessage: '',
    quickPrompts: [
        'Bagaimana cara mengajukan klaim?',
        'Saya menemukan barang. Apa yang perlu saya tulis?',
    ],

    reset() {
        this.messages = [];
        this.input = '';
        this.error = '';
        this.lastMessage = '';
        this.$nextTick(() => this.$refs.input?.focus());
    },

    async send(text) {
        const message = (text ?? this.input).trim();

        if (message.length < 2 || this.loading) {
            return;
        }

        this.error = '';
        this.lastMessage = message;
        this.messages.push({ role: 'user', content: message });
        this.input = '';
        this.loading = true;
        this.scrollToBottom();

        const history = this.messages
            .slice(0, -1)
            .slice(-8)
            .map(({ role, content }) => ({ role, content: content.slice(0, 1000) }));

        try {
            const response = await fetch(this.$el.dataset.endpoint ?? '/asisten/chat', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ message, history }),
            });

            if (response.status === 429) {
                this.error = 'Terlalu banyak pertanyaan. Tunggu sebentar sebelum mencoba lagi.';
                return;
            }
            if (!response.ok) throw new Error('request failed');

            const data = await response.json();
            const reply = (data.reply ?? '').trim();

            if (reply === '') {
                throw new Error('empty reply');
            }

            this.messages.push({ role: 'assistant', content: reply });
        } catch {
            this.error = 'Belum ada jawaban. Periksa koneksi Anda lalu coba lagi.';
        } finally {
            this.loading = false;
            this.scrollToBottom();
            if (this.$el.open) this.$nextTick(() => this.$refs.input?.focus());
        }
    },

    retry() {
        if (this.lastMessage) {
            const message = this.lastMessage;

            if (this.messages.at(-1)?.role === 'user') {
                this.messages.pop();
            }

            this.send(message);
        }
    },

    scrollToBottom() {
        this.$nextTick(() => {
            const list = this.$refs.list;

            if (list) {
                list.scrollTop = list.scrollHeight;
            }
        });
    },
}));

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    if (form.method === 'get') return;

    const confirmation = event.submitter?.dataset.confirm ?? form.dataset.confirm;
    if (confirmation && !window.confirm(confirmation)) {
        event.preventDefault();
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';

    const submitter = event.submitter;

    if (submitter instanceof HTMLButtonElement) {
        submitter.setAttribute('aria-busy', 'true');
        if (submitter.childElementCount === 0) {
            submitter.dataset.label = submitter.textContent;
            submitter.textContent = 'Mengirim…';
        }
    }
});

window.addEventListener('pageshow', () => {
    for (const form of document.querySelectorAll('form[data-submitting]')) {
        delete form.dataset.submitting;
        const button = form.querySelector('[aria-busy]');
        button?.removeAttribute('aria-busy');
        if (button?.dataset.label) button.textContent = button.dataset.label;
    }
});

for (const menu of document.querySelectorAll('[data-menu]')) {
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    menu.addEventListener('focusout', event => {
        if (event.relatedTarget && !menu.contains(event.relatedTarget)) menu.open = false;
    });
}

for (const photo of document.querySelectorAll('img[data-photo]')) {
    const unavailable = () => {
        const link = photo.closest('[data-photo-link]');
        if (link) link.replaceWith('Foto belum tersedia');
        else photo.remove();
    };
    photo.addEventListener('error', unavailable);
    if (photo.complete && !photo.naturalWidth) unavailable();
}

Alpine.start();
Alpine.nextTick(() => {
    document.querySelector('[aria-invalid=true]')?.focus();
});
