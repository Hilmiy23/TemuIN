<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeminiChatService
{
    private const MAX_HISTORY = 8;

    private const RETRYABLE_STATUS_CODES = [404, 408, 429, 500, 502, 503, 504];

    public function isConfigured(): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     */
    public function reply(string $message, array $history = []): string
    {
        if (! $this->isConfigured()) {
            return $this->offlineReply($message);
        }

        $payload = [
            'systemInstruction' => [
                'parts' => [['text' => $this->systemInstruction($message)]],
            ],
            'contents' => $this->contents($message, $history),
            'generationConfig' => [
                'temperature' => 0.4,
                'maxOutputTokens' => 600,
            ],
        ];

        $models = $this->models();
        $totalTimeout = max(1, (float) config('services.gemini.timeout', 12));
        $deadline = hrtime(true) + (int) ($totalTimeout * 1_000_000_000);
        $modelTimeout = $totalTimeout / max(1, count($models));

        foreach ($models as $index => $model) {
            $remaining = ($deadline - hrtime(true)) / 1_000_000_000;

            if ($remaining <= 0) {
                break;
            }

            $timeout = min($modelTimeout, $remaining);

            try {
                $response = Http::connectTimeout(min(3.0, $timeout))
                    ->timeout($timeout)
                    ->acceptJson()
                    ->withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])
                    ->post($this->endpoint($model), $payload);
            } catch (ConnectionException $exception) {
                Log::warning('Gemini chat request failed.', [
                    'model' => $model,
                    'exception' => $exception::class,
                ]);

                if ($index < count($models) - 1 && hrtime(true) < $deadline) {
                    continue;
                }

                break;
            }

            if ($response->failed()) {
                Log::warning('Gemini chat request failed.', [
                    'model' => $model,
                    'status' => $response->status(),
                ]);

                if (in_array($response->status(), self::RETRYABLE_STATUS_CODES, true)
                    && $index < count($models) - 1) {
                    continue;
                }

                break;
            }

            if (data_get($response->json(), 'candidates.0.finishReason') === 'MAX_TOKENS') {
                Log::warning('Gemini chat request reached its output token limit.', ['model' => $model]);

                if ($index < count($models) - 1) {
                    continue;
                }

                break;
            }

            $text = collect(data_get($response->json(), 'candidates.0.content.parts', []))
                ->filter(fn (array $part): bool => filled($part['text'] ?? null) && ! ($part['thought'] ?? false))
                ->pluck('text')
                ->implode('');

            if (filled(trim($text))) {
                return $this->removePrivateData(trim($text));
            }

            Log::warning('Gemini chat request returned no answer.', ['model' => $model]);
        }

        return $this->offlineReply($message);
    }

    /**
     * @return array<int, string>
     */
    private function models(): array
    {
        $primary = trim((string) config('services.gemini.model', 'gemini-3.5-flash-lite'));
        $fallback = trim((string) config('services.gemini.fallback_model', 'gemini-3.1-flash-lite'));

        return array_values(array_unique(array_filter([$primary, $fallback])));
    }

    private function endpoint(string $model): string
    {
        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array<int, array{role: string, parts: array<int, array{text: string}>}>
     */
    private function contents(string $message, array $history): array
    {
        $contents = [];

        foreach (array_slice($history, -self::MAX_HISTORY) as $turn) {
            $content = $this->removePrivateData(trim((string) ($turn['content'] ?? '')));

            if ($content === '') {
                continue;
            }

            $contents[] = [
                'role' => ($turn['role'] ?? '') === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $content]],
            ];
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $this->removePrivateData($message)]],
        ];

        return $contents;
    }

    private function systemInstruction(string $message): string
    {
        return <<<PROMPT
Anda adalah "Asisten TemuIN" untuk barang hilang dan temuan di Kampus 1 Ketintang, Universitas Negeri Surabaya (UNESA).

Aturan:
- Jawab dalam bahasa Indonesia yang santai, ringkas, dan jelas. Maksimal sekitar 120 kata. Langsung jawab tanpa sapaan, penutup, atau emoji.
- Jawab sesuai pertanyaan; jangan menambahkan langkah atau menawarkan fitur lain yang tidak diminta.
- Untuk mencari barang yang hilang, arahkan ke Cari barang lalu pilih Temuan. Untuk mencari pemilik barang yang ditemukan, pilih Hilang. Gunakan nama atau ciri barang dan filter lokasi.
- Jika pertanyaan menyebut barang atau laporan tertentu, sebutkan laporan aktif yang cocok beserta lokasinya, lalu arahkan ke Cari barang untuk membuka detail.
- Jangan menyarankan Buat laporan ketika pengguna sedang mencari laporan atau barang.
- Untuk membuat laporan barang yang ditemukan atau hilang, arahkan pengguna membuka Buat laporan.
- Siapa pun bisa masuk dengan akun Google yang emailnya terverifikasi. Profil wajib memiliki nomor WhatsApp Indonesia yang unik, tanpa OTP.
- Pilih gedung atau fasilitas sebagai lokasi, lalu tulis lantai, ruang, atau bagian tempat pada detail lokasi. Kode gedung berbeda harus dibedakan, misalnya A1 dan A10.
- Data di bawah hanya mencakup sebagian laporan aktif yang cocok dengan pertanyaan. Jangan menyimpulkan barang tidak ada; arahkan pengguna memeriksa semua laporan melalui Cari barang.
- Setiap laporan perlu pertanyaan verifikasi. Pembuat laporan memeriksa pengajuan. Setiap akun boleh mengirim satu pengajuan per laporan. Persetujuan menolak pengajuan lain yang masih menunggu.
- Untuk laporan kehilangan, penemu menjawab pertanyaan pemilik dan wajib mengunggah foto barang. Untuk laporan temuan, pemilik menjawab pertanyaan penemu dan foto bukti opsional. Jawaban minimal 15 karakter, foto maksimal 4 MB.
- JANGAN pernah meminta atau membagikan email, nomor HP/WhatsApp, atau isi bukti klaim. Data itu privat.
- Nomor WhatsApp hanya terlihat oleh kedua pihak setelah persetujuan hingga serah terima selesai atau dibatalkan. Pemilik barang memilih Konfirmasi barang diterima agar laporan selesai. Kedua pihak bisa membatalkan dengan alasan untuk membuka kembali laporan.
- Gunakan hanya fakta yang tersedia. Jika tidak yakin, arahkan ke Panduan.
- Jangan menjanjikan barang pasti ditemukan atau klaim pasti disetujui.

Data publik saat ini:
{$this->groundingContext($message)}
PROMPT;
    }

    private function groundingContext(string $message): string
    {
        $categories = Category::query()->orderBy('name')->limit(20)->pluck('name')->map($this->removePrivateData(...))->implode(', ');
        $locations = Location::query()->orderBy('name')->limit(20)->pluck('name')->map($this->removePrivateData(...))->implode(', ');

        $items = Item::query()
            ->visible()
            ->whereIn('status', ['open', 'in_verification'])
            ->search($this->searchTerm($message))
            ->with(['category', 'location'])
            ->latest('created_at')
            ->limit(6)
            ->get()
            ->map(fn (Item $item): string => sprintf(
                '- %s | %s | %s | %s',
                $item->isLost() ? 'Hilang' : 'Ditemukan',
                $this->removePrivateData(Str::limit($item->title, 80)),
                $this->removePrivateData($item->category?->name ?? '-'),
                $this->removePrivateData($item->location?->name ?? '-'),
            ))
            ->implode("\n");

        return implode("\n", [
            'Kategori: '.($categories ?: '-'),
            'Lokasi: '.($locations ?: '-'),
            "Laporan aktif yang mungkin cocok:\n".($items ?: '- Belum ada hasil yang cocok dengan pencarian ini.'),
        ]);
    }

    private function removePrivateData(string $text): string
    {
        $text = preg_replace('/(?<![\w.+-])[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u', '[email disamarkan]', $text) ?? $text;

        return preg_replace_callback(
            '/(?<![\pL\pN])[+\d(][\d\s().-]{6,}\d(?![\pL\pN])/u',
            static function (array $match): string {
                $digits = preg_replace('/\D/u', '', $match[0]) ?? '';

                return strlen($digits) >= 9 ? '[nomor telepon disamarkan]' : $match[0];
            },
            $text,
        ) ?? $text;
    }

    private function offlineReply(string $message): string
    {
        $question = Str::lower($message);

        if (Str::contains($question, ['pengajuan masuk', 'klaim masuk', 'penemuan masuk'])) {
            return 'Buka Aktivitas saya, lalu pilih Pengajuan masuk. Periksa jawaban dan bukti sebelum menyetujui. Pengajuan lain yang masih menunggu untuk barang itu akan ditolak.';
        }

        if (preg_match('/\b(masuk|login|daftar akun|kata sandi)\b/u', $question)) {
            return 'Pilih Masuk dengan Google dan gunakan akun dengan email terverifikasi. Lengkapi nama dan nomor WhatsApp di profil. Satu nomor hanya bisa dipakai satu akun.';
        }

        if (Str::contains($question, ['whatsapp', 'email', 'kontak', 'nomor telepon', 'data pribadi', 'privasi'])) {
            return 'Nomor WhatsApp wajib diisi di profil, tanpa OTP. Hanya pemilik dan penemu yang bisa melihat kontak masing-masing setelah pengajuan disetujui. Kontak disembunyikan lagi setelah serah terima selesai atau dibatalkan.';
        }

        if (Str::contains($question, ['serah terima', 'barang diterima', 'klaim disetujui', 'pengajuan disetujui', 'penemuan diterima'])) {
            return 'Buka laporan dan pilih Hubungi via WhatsApp. Setelah barang diterima, pemilik memilih Konfirmasi barang diterima untuk menyelesaikan laporan. Jika gagal, pilih Batalkan serah terima dan tulis alasannya agar laporan dibuka kembali.';
        }

        if (Str::contains($question, ['foto bukti', 'bukti penemuan', 'klaim', 'pengajuan'])) {
            return 'Pada laporan temuan, jawab pertanyaan penemu. Foto bukti opsional. Pada laporan kehilangan, jawab pertanyaan pemilik dan wajib unggah foto barang yang Anda temukan. Tulis minimal 15 karakter. Ukuran foto maksimal 4 MB.';
        }

        if ((Str::contains($question, ['menemukan barang', 'barang temuan']) && Str::contains($question, ['lapor', 'buat', 'tulis']))
            || (Str::contains($question, ['menemukan', 'menemukan barang']) && Str::contains($question, ['tulis', 'isi', 'apa yang']))) {
            return 'Pilih Buat laporan dan pilih Saya menemukan barang. Isi nama dan ciri, kategori, tanggal, lokasi, bagian lokasi, serta keterangan. Tambahkan pertanyaan untuk pemilik dan sisakan satu ciri khusus untuk memeriksa klaim.';
        }

        if (preg_match('/\b(lapor|laporkan|melapor|melaporkan|buat|membuat)\b/u', $question) === 1) {
            if (Str::contains($question, ['kehilangan', 'hilang'])) {
                return 'Pilih Buat laporan lalu Saya kehilangan barang. Isi ciri barang, kategori, tanggal, lokasi terakhir terlihat, dan keterangan. Tanyakan satu ciri khusus kepada penemu tanpa menuliskan jawabannya.';
            }

            return 'Pilih Buat laporan lalu tentukan apakah Anda kehilangan atau menemukan barang. Isi ciri barang, kategori, tanggal, lokasi, keterangan, dan pertanyaan verifikasi.';
        }

        if (Str::contains($question, ['mencari', 'cari', 'di mana', 'dimana', 'ada ', 'apakah ada', 'hilang', 'laporan', ' di '])
            || preg_match('/\b[a-z]\d{1,2}\b/u', $question)) {
            return $this->offlineSearchReply($message);
        }

        return 'Saya bisa membantu mencari barang, membuat laporan, atau mengajukan klaim. Langkah lengkapnya ada di Panduan.';
    }

    private function offlineSearchReply(string $message): string
    {
        $question = Str::lower($message);

        if (preg_match('/\b(bagaimana|cara)\b/u', $question) === 1
            && Str::contains($question, ['cari', 'mencari'])) {
            return 'Buka Cari barang. Jika kehilangan barang, pilih Temuan; cari nama atau cirinya dan persempit dengan filter lokasi. Jika mencari pemilik barang yang Anda temukan, pilih Hilang.';
        }

        $type = Str::contains($question, ['cari pemilik', 'mencari pemilik', 'laporan kehilangan', 'laporan hilang', 'ada yang kehilangan', 'seseorang kehilangan'])
            ? 'lost'
            : 'found';

        $items = Item::query()
            ->visible()
            ->where('type', $type)
            ->whereIn('status', ['open', 'in_verification'])
            ->search($this->searchTerm($message))
            ->with('location')
            ->latest('created_at')
            ->limit(3)
            ->get();

        if ($items->isNotEmpty()) {
            $label = $type === 'found' ? 'temuan' : 'kehilangan';

            return "Laporan {$label} yang mungkin cocok: ".implode('; ', $items->map(fn (Item $item): string => sprintf(
                '%s di %s',
                $this->removePrivateData($item->title),
                $this->removePrivateData($item->location?->name ?? 'lokasi belum dicantumkan'),
            ))->all()).'. Buka Cari barang untuk melihat detailnya. Foto, jika tersedia, dan keterangan lengkap ada di halaman laporan.';
        }

        $typeHint = $type === 'found' ? 'Temuan' : 'Hilang';

        return "Saya belum menemukan laporan {$typeHint} aktif yang cocok. Buka Cari barang, pilih {$typeHint}, lalu coba nama barang atau filter lokasi untuk memeriksa semua laporan aktif.";
    }

    private function searchTerm(string $message): string
    {
        $term = str_replace(['[email disamarkan]', '[nomor telepon disamarkan]'], ' ', $this->removePrivateData(Str::lower($message)));

        return trim(preg_replace(
            '/\b(bagaimana|cara|saya|aku|ingin|mau|cari|mencari|pemilik|temukan|menemukan|ada|apa|apakah|dimana|di|mana|bisa|laporan|barang|hilang|kehilangan|temuan|ditemukan|kah|itu|ini|tidak|belum|dong|ya|tolong|yang|siapa|seseorang|kampus|unesa|ketintang|sekitar|dekat|tertinggal)\b/u',
            ' ',
            $term,
        ) ?? $term, " \t\n\r\0\x0B?!.,");
    }
}
