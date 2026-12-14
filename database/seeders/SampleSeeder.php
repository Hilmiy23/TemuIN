<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\Location;
use App\Models\User;
use App\Notifications\AbuseReported;
use App\Notifications\NewCommentPosted;
use Illuminate\Database\Seeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SampleSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists() || Item::exists()) {
            throw new RuntimeException('Data demo hanya untuk database tanpa akun dan laporan. Gunakan CampusSeeder untuk data kampus saja.');
        }

        DB::transaction(function (): void {
            $this->call(CampusSeeder::class);
            $users = $this->seedUsers();
            $items = $this->seedItems($users);
            $this->call(PresentationSeeder::class, false, compact('users', 'items'));
            $this->seedComments($items, $users);
            $this->seedReports($items, $users);
            DatabaseNotification::where('created_at', '<', now()->subDays(2))
                ->whereIn('notifiable_id', array_column($users, 'id'))
                ->where('notifiable_type', $users['admin']->getMorphClass())
                ->update(['read_at' => now()->subDay()]);
        });
    }

    private function photo(string $name): string
    {
        $path = "items/demo-{$name}.webp";
        $contents = file_get_contents(__DIR__."/photos/{$name}.webp");
        if (! Storage::disk(config('filesystems.media_disk'))->put($path, $contents)) {
            throw new RuntimeException("Foto contoh {$name} gagal disimpan.");
        }

        return $path;
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $users = [];
        foreach (['admin' => 'Admin TemuIN', 'kaka' => 'KaKa', 'ersan' => 'Ersan', 'tedskuy' => 'Tedskuy', 'khfi' => 'Khfi', 'fuad' => 'Fuad'] as $key => $name) {
            $index = count($users);
            $users[$key] = Carbon::withTestNow(now()->subDays(40 - 4 * $index), fn () => User::create([
                'name' => $name,
                'email' => $key.'@temuin.test',
                'password' => 'password1234',
                'role' => $key === 'admin' ? 'admin' : 'demo',
                'whatsapp' => User::DEMO_WHATSAPP[$index],
            ]));
        }

        return $users;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, Item>
     */
    private function seedItems(array $users): array
    {
        $categories = Category::pluck('id', 'slug');
        $locations = Location::pluck('id', 'code');
        $data = [
            'dompet-hitam' => [
                'user' => 'kaka',
                'type' => 'found',
                'title' => 'Dompet kulit hitam berisi kartu mahasiswa',
                'category' => 'dompet-kartu',
                'location' => 'F5',
                'specific' => 'Meja makan di kantin F5',
                'posted' => now()->subHours(27),
                'verification_question' => 'Apa warna lapisan dalam dompet dan apa isi saku kecilnya?',
                'description' => 'Saya menemukan dompet kulit hitam di Food Court F5 setelah makan siang. Di dalamnya ada KTM dan beberapa kartu lain. Dompet masih saya simpan.',
            ],
            'ransel-abu' => [
                'user' => 'ersan',
                'type' => 'lost',
                'title' => 'Tas ransel abu-abu tertinggal di perpustakaan',
                'verification_question' => 'Apa warna sampul dan karet pengikat buku catatan di dalam ransel?',
                'category' => 'tas-ransel',
                'location' => 'G7',
                'specific' => 'Meja baca perpustakaan FEB, ruang G7.01.05',
                'posted' => now()->subHours(9),
                'description' => 'Saya meninggalkan ransel abu-abu di meja baca dekat rak jurnal. Waktu saya kembali ke perpustakaan FEB, tasnya sudah tidak ada.',
            ],
            'earphone-putih' => [
                'user' => 'tedskuy',
                'type' => 'found',
                'title' => 'Earphone TWS putih di Lab RPL',
                'category' => 'elektronik',
                'location' => 'A10',
                'specific' => 'Meja komputer di Lab RPL A100303, lantai 3',
                'posted' => today()->subDays(4)->setTime(10, 30),
                'verification_question' => 'Apa tanda di belakang kotak pengisi daya dan di sisi mana letaknya?',
                'description' => 'Saya menemukan sepasang earphone putih beserta kotak pengisi dayanya setelah praktikum di Lab RPL. Keduanya masih saya simpan.',
            ],
            'kunci-motor' => [
                'user' => 'khfi',
                'type' => 'lost',
                'title' => 'Kunci motor dengan gantungan spiral biru',
                'verification_question' => 'Apa tanda khusus di balik kepala kunci motor?',
                'category' => 'kunci',
                'location' => 'PARKIR-KT',
                'specific' => 'Area parkir motor lantai 1',
                'posted' => now()->subHours(3),
                'description' => 'Terakhir saya pegang kunci motor ini saat berjalan dari parkiran lantai satu ke tangga. Gantungannya berbentuk spiral biru.',
            ],
            'kartu-mahasiswa' => [
                'user' => 'kaka',
                'type' => 'found',
                'title' => 'Kartu mahasiswa dalam tempat kartu',
                'category' => 'dokumen',
                'location' => 'A1',
                'specific' => 'Lorong lantai 1',
                'posted' => today()->subDays(5)->setTime(9, 40),
                'verification_question' => 'Apa warna stiker dan gambar di balik tempat kartu?',
                'description' => 'Saya menemukan kartu mahasiswa di lorong Gedung A1. Kartu masih berada di dalam tempat kartu bening dengan tali biru.',
            ],
            'jaket-navy' => [
                'user' => 'fuad',
                'type' => 'lost',
                'title' => 'Jaket hoodie biru tua bermotif api',
                'verification_question' => 'Apa ukuran jaket dan tulisan tangan pada label di bagian dalamnya?',
                'category' => 'pakaian-aksesori',
                'location' => 'G2',
                'specific' => 'Auditorium FEB, kursi baris ketiga',
                'posted' => today()->subDays(3)->setTime(14, 10),
                'description' => 'Hoodie biru tua saya tertinggal di sandaran kursi setelah seminar karier di auditorium G2. Ada gambar bintang di kedua lengannya.',
            ],
            'botol-minum' => [
                'user' => 'tedskuy',
                'type' => 'found',
                'title' => 'Botol minum stainless hitam',
                'category' => 'pakaian-aksesori',
                'location' => 'F5',
                'specific' => 'Meja makan di Food Court F5',
                'posted' => now()->subHours(6),
                'verification_question' => 'Apa tulisan pada stiker di bagian bawah botol?',
                'description' => 'Saya menemukan botol minum hitam dengan tutup perak di kantin F5. Ada stiker kecil di dasar botol.',
            ],
            'charger-laptop' => [
                'user' => 'ersan',
                'type' => 'lost',
                'title' => 'Charger laptop 65W tertinggal di lab',
                'verification_question' => 'Apa bekas yang terlihat di atas logo Dell pada bagian bawah adaptor?',
                'category' => 'elektronik',
                'location' => 'A10',
                'specific' => 'Meja praktikum Lab RPL A100303, lantai 3',
                'posted' => today()->subDays(10)->setTime(11, 20),
                'description' => 'Charger laptop hitam 65W saya tertinggal setelah kelas pemrograman. Terakhir saya pakai di meja paling belakang Lab RPL.',
            ],
            'kunci-mobil' => [
                'user' => 'fuad',
                'type' => 'found',
                'title' => 'Kunci mobil dengan remote di lapangan basket',
                'category' => 'kunci',
                'location' => 'BASKET-KT',
                'specific' => 'Pinggir lapangan',
                'posted' => now()->subHours(20),
                'verification_question' => 'Apa tanda di bagian belakang gantungan kuncinya?',
                'description' => 'Saya menemukan kunci mobil dengan remote hitam di pinggir lapangan basket setelah pertandingan. Ada tiga tombol di bagian depan remote.',
            ],
            'dompet-motif' => [
                'user' => 'tedskuy',
                'type' => 'lost',
                'title' => 'Dompet koin rajut bermotif zigzag',
                'verification_question' => 'Apa warna lapisan dalam dompet dan benda apa yang ada di dalamnya selain uang?',
                'category' => 'dompet-kartu',
                'location' => 'UKM-KT',
                'specific' => 'Area kegiatan mahasiswa',
                'posted' => today()->subDays(6)->setTime(16, 10),
                'description' => 'Dompet rajut kecil saya hilang setelah rapat di Gedung UKM. Warnanya kuning kecokelatan dengan tali serut dan motif zigzag gelap.',
            ],
            'payung-biru' => [
                'user' => 'kaka',
                'type' => 'found',
                'title' => 'Payung biru tua di Gedung A1',
                'category' => 'pakaian-aksesori',
                'location' => 'A1',
                'specific' => 'Lorong lantai 1 dekat pintu masuk',
                'posted' => today()->subDays(12)->setTime(13, 15),
                'verification_question' => 'Apa tanda di gagang payung dan apa tulisan di bagian dalam sarungnya?',
                'description' => 'Saya menemukan payung biru tua beserta sarungnya di bangku dekat pintu masuk Gedung A1 setelah hujan reda.',
            ],
            'flashdisk' => [
                'user' => 'khfi',
                'type' => 'lost',
                'title' => 'Flashdisk 32GB berisi file tugas akhir',
                'verification_question' => 'Apa tulisan kecil pada sisi belakang flashdisk?',
                'category' => 'elektronik',
                'location' => 'G7',
                'specific' => 'Meja baca perpustakaan FEB, ruang G7.01.05',
                'posted' => now()->subHours(32),
                'description' => 'Flashdisk SanDisk 32GB abu-abu saya tertinggal di meja baca perpustakaan FEB. Di dalamnya ada file tugas akhir. Kalau menemukannya, mohon jangan diformat.',
            ],
            'kacamata' => [
                'user' => 'tedskuy',
                'type' => 'found',
                'title' => 'Kacamata hitam berbingkai bulat',
                'category' => 'pakaian-aksesori',
                'location' => 'BASKET-KT',
                'specific' => 'Bangku di pinggir lapangan basket',
                'posted' => today()->subDays(3)->setTime(16, 40),
                'verification_question' => 'Apa warna tempat kacamata dan apa tulisan di bagian dalamnya?',
                'description' => 'Saya menemukan kacamata ini di pinggir lapangan setelah latihan basket. Kacamata dan tempatnya masih saya simpan.',
            ],
            'ransel' => [
                'user' => 'ersan',
                'type' => 'lost',
                'title' => 'Ransel biru tua tertinggal di auditorium',
                'category' => 'tas-ransel',
                'location' => 'G2',
                'specific' => 'Auditorium FEB, kursi dekat lorong',
                'posted' => today()->subDays(8)->setTime(11, 50),
                'verification_question' => 'Apa motif sampul buku di kantong utama dan alat tulis apa yang ada di sebelahnya?',
                'description' => 'Saya baru sadar ransel biru tua saya tertinggal setelah seminar selesai. Terakhir saya taruh di bawah kursi dekat lorong.',
            ],
            'iphone' => [
                'user' => 'kaka',
                'type' => 'lost',
                'title' => 'iPhone 13 hitam',
                'category' => 'elektronik',
                'location' => 'A1',
                'specific' => 'Lorong lantai 1',
                'posted' => now()->subHours(2),
                'verification_question' => 'Apa gambar di layar kunci dan tanda di bagian dalam casing?',
                'description' => 'Terakhir saya memakai iPhone 13 hitam ini di lorong lantai satu Gedung A1. Saat sampai di kelas, ponsel sudah tidak ada di saku.',
            ],
            'headphone' => [
                'user' => 'kaka',
                'type' => 'found',
                'title' => 'Headphone hitam di ruang baca',
                'category' => 'elektronik',
                'location' => 'G7',
                'specific' => 'Meja baca perpustakaan FEB, ruang G7.01.05',
                'posted' => now()->subHours(4),
                'verification_question' => 'Apa tanda di bagian dalam bando dan bantalan sebelah mana yang mengelupas?',
                'description' => 'Saya menemukan headphone hitam di sebelah stopkontak meja baca perpustakaan FEB. Headphone masih saya simpan.',
            ],
            'smartwatch' => [
                'user' => 'kaka',
                'type' => 'lost',
                'title' => 'Smartwatch hitam tertinggal di Gedung A9',
                'category' => 'elektronik',
                'location' => 'A9',
                'specific' => 'Meja dekat jendela ruang praktikum',
                'posted' => now()->subHours(15),
                'verification_question' => 'Bagaimana tampilan jam saat layar menyala dan apa tanda di balik talinya?',
                'description' => 'Saya melepas smartwatch hitam saat praktikum di Gedung A9. Seingat saya, jamnya masih di meja dekat jendela saat saya keluar.',
            ],
            'kalkulator' => [
                'user' => 'ersan',
                'type' => 'found',
                'title' => 'Kalkulator scientific di Gedung C1',
                'category' => 'elektronik',
                'location' => 'C1',
                'specific' => 'Bawah kursi baris kedua ruang kuliah',
                'posted' => now()->subHours(22),
                'verification_question' => 'Apa tulisan di dalam penutup kalkulator dan apa warna stiker di belakangnya?',
                'description' => 'Saat merapikan kursi setelah kelas, saya menemukan kalkulator scientific di lantai. Kalkulator masih saya simpan bersama penutupnya.',
            ],
            'tas-selempang' => [
                'user' => 'khfi',
                'type' => 'lost',
                'title' => 'Tas selempang hitam di Masjid Baitul Makmur',
                'category' => 'tas-ransel',
                'location' => 'MASJID-BM',
                'specific' => 'Rak penitipan barang dekat pintu masuk',
                'posted' => today()->subDays(2)->setTime(13, 5),
                'verification_question' => 'Apa isi saku depan dan bagaimana kondisi ritsletingnya?',
                'description' => 'Tas selempang hitam saya tertinggal di rak penitipan barang setelah salat zuhur. Saya sudah memeriksa rak lain di dekat pintu masuk.',
            ],
            'mouse' => [
                'user' => 'fuad',
                'type' => 'found',
                'title' => 'Mouse wireless di ruang diskusi',
                'category' => 'elektronik',
                'location' => 'I3',
                'specific' => 'Meja diskusi dekat papan tulis',
                'posted' => today()->subDays(7)->setTime(10, 25),
                'verification_question' => 'Apa tanda di bawah mouse dan di mana penerima USB disimpan?',
                'description' => 'Saya menemukan mouse wireless di ruang diskusi Gedung I3. Mouse sudah saya titipkan kepada petugas gedung.',
            ],
        ];

        $items = [];
        foreach ($data as $key => $row) {
            $items[$key] = Carbon::withTestNow($row['posted'], fn () => Item::create([
                'user_id' => $users[$row['user']]->id,
                'category_id' => $categories[$row['category']],
                'location_id' => $locations[$row['location']],
                'type' => $row['type'],
                'title' => $row['title'],
                'specific_location' => $row['specific'],
                'incident_date' => $row['posted']->toDateString(),
                'description' => $row['description'],
                'photo_path' => $this->photo($key),
                'verification_question' => $row['verification_question'],
                'status' => 'open',
            ]));
        }

        return $items;
    }

    /**
     * @param  array<string, Item>  $items
     * @param  array<string, User>  $users
     */
    private function seedComments(array $items, array $users): void
    {
        $comments = [
            ['dompet-hitam', 'khfi', 17, 'Ini di deretan meja dekat penjual minuman, ya?'],
            ['dompet-hitam', 'kaka', 28, 'Iya, di meja kedua dari ujung. Kalau merasa punya, silakan ajukan klaim.'],
            ['ransel-abu', 'tedskuy', 12, 'Sudah coba tanya petugas perpustakaan di lantai satu?'],
            ['ransel-abu', 'ersan', 25, 'Sudah, tapi katanya belum ada yang menitipkan tas.'],
            ['kunci-motor', 'fuad', 20, 'Tadi saya lihat ada yang menyerahkan kunci ke petugas parkir dekat pintu keluar.'],
            ['kunci-motor', 'khfi', 34, 'Terima kasih, nanti saya cek ke sana.'],
            ['iphone', 'khfi', 14, 'Coba tanyakan juga ke petugas Gedung A1. Biasanya barang yang tertinggal dikumpulkan di sana.'],
            ['iphone', 'kaka', 37, 'Sudah saya tanyakan. Petugasnya juga mau bantu cek ke ruang kelas.'],
            ['flashdisk', 'fuad', 45, 'Ada flashdisk tertinggal di komputer dekat meja petugas. Mungkin itu yang dicari.'],
            ['jaket-navy', 'kaka', 51, 'Panitia seminar masih di G2. Saya bantu tanyakan, ya.'],
            ['jaket-navy', 'fuad', 63, 'Boleh, terima kasih. Saya sudah telanjur pulang.'],
            ['kunci-mobil', 'ersan', 29, 'Saya bagikan laporan ini ke grup tim basket dulu.'],
            ['kartu-mahasiswa', 'tedskuy', 19, 'Kalau belum ada yang mengambil, bisa dititipkan ke bagian akademik.'],
            ['headphone', 'fuad', 23, 'Teman saya juga cari headphone sejak dari perpustakaan. Saya kirim tautannya ke dia.'],
            ['payung-biru', 'ersan', 175, 'Terima kasih, payungnya sudah saya ambil di A1.'],
        ];

        foreach ($comments as [$key, $author, $minutes, $body]) {
            $item = $items[$key];
            $user = $users[$author];
            Carbon::withTestNow($item->created_at->addMinutes($minutes), function () use ($item, $user, $body): void {
                $comment = $item->comments()->create(['user_id' => $user->id, 'body' => $body]);
                if ($user->id !== $item->user_id) {
                    $item->user->notify(new NewCommentPosted($comment));
                }
            });
        }
    }

    /**
     * @param  array<string, Item>  $items
     * @param  array<string, User>  $users
     */
    private function seedReports(array $items, array $users): void
    {
        $reports = [
            ['ransel-abu', 'fuad', 'spam', 'Saya melihat laporan tas serupa di grup FEB. Mohon periksa apakah laporannya ganda.', false],
            ['dompet-motif', 'khfi', 'other', 'Mohon cek lokasi rapat. Seingat saya acaranya pindah dari Gedung UKM ke Gema.', true],
            ['botol-minum', 'ersan', 'other', 'Saya melihat botol serupa di kantin dekat G2. Mohon pastikan lokasi temuannya benar di F5.', false],
            ['earphone-putih', 'kaka', 'fraud', 'Ada yang mengaku pemilik earphone ini di grup praktikum dan meminta uang untuk pengiriman. Mohon diperiksa.', true],
        ];

        $admin = $users['admin'];
        foreach ($reports as [$key, $reporter, $reason, $details, $reviewed]) {
            $item = $items[$key];
            $at = $item->created_at->addHours(3);
            $report = Carbon::withTestNow($at, function () use ($item, $users, $reporter, $reason, $details, $admin): ItemReport {
                $report = $item->reports()->create([
                    'reporter_id' => $users[$reporter]->id,
                    'reason' => $reason,
                    'details' => $details,
                    'status' => 'pending',
                ]);
                $admin->notify(new AbuseReported($report));

                return $report;
            });
            if ($reviewed) {
                Carbon::withTestNow($at->addHour(), fn () => $report->update([
                    'status' => 'reviewed', 'reviewed_by' => $admin->id, 'reviewed_at' => now(),
                ]));
            }
        }
    }
}
