# TemuIN

TemuIN adalah aplikasi web untuk melaporkan dan mencari barang hilang maupun temuan di Kampus 1 Universitas Negeri Surabaya (UNESA), Ketintang.

Pengunjung dapat mencari barang tanpa masuk ke akun. Pencarian mengenali kombinasi nama barang dan kode gedung, misalnya `earphone A10`. Hasilnya dapat disaring berdasarkan kategori, lokasi, jenis, dan status laporan.

![Beranda TemuIN dengan kolom pencarian, filter, serta daftar barang hilang dan temuan di UNESA Ketintang](docs/beranda.webp)

## Alur Pelaporan dan Serah Terima

1. Pelapor mencantumkan lokasi, tanggal, dan ciri barang. Untuk verifikasi, pelapor menanyakan detail yang tidak diungkap dalam laporan, misalnya isi saku kecil dompet.
2. Setiap pengajuan memerlukan jawaban atas pertanyaan pelapor. Foto bukti wajib bagi penemu yang menanggapi laporan kehilangan dan opsional bagi pemilik yang mengklaim barang temuan. Jawaban dan foto bukti bersifat privat.
3. Saat pelapor menyetujui satu pengajuan, TemuIN otomatis menolak pengajuan lain yang masih menunggu. Hanya pemilik dan penemu yang dapat melihat nomor WhatsApp satu sama lain selama serah terima berlangsung.
4. Laporan selesai setelah pemilik mengonfirmasi penerimaan barang. Jika salah satu pihak membatalkan serah terima, laporan kembali terbuka.

Pengguna dapat berbagi informasi melalui komentar dan menerima notifikasi tentang pengajuan. Admin menangani pengaduan serta mengelola akun, laporan, kategori, dan lokasi kampus.

## Teknologi yang Digunakan

| Komponen | Teknologi |
| --- | --- |
| Aplikasi | PHP, Laravel 13, MySQL 8 |
| Antarmuka | Blade, Alpine.js, Tailwind CSS 4, Vite |
| Autentikasi | Laravel Socialite untuk Google OAuth, Laravel Sanctum untuk API |
| Asisten TemuIN | Google Gemini (opsional) |

## Instalasi Lokal

### Prasyarat

- Git
- PHP 8.4.1 atau lebih baru dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, dan `curl`
- Composer 2
- Node.js 22.13 atau lebih baru dan npm
- MySQL 8

### 1. Instalasi Dependensi

```bash
git clone https://github.com/Hilmiy23/TemuIN.git
cd TemuIN
composer install
npm ci
cp .env.example .env
```

### 2. Konfigurasi Database dan Penyimpanan

Konfigurasi bawaan di `.env.example` menggunakan database MySQL bernama `temuin`.

```sql
CREATE DATABASE temuin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Pengaturan koneksi MySQL di `.env` mencakup `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

Seeder bawaan menyediakan [kategori barang dan lokasi kampus](database/seeders/CampusSeeder.php). Data contoh tambahan tersedia melalui `SampleSeeder` dan hanya dapat dimuat jika database belum berisi akun atau laporan.

```bash
php artisan db:seed --class=SampleSeeder
```

Pada instalasi yang sudah berisi data contoh, `php artisan demo:refresh-photos` memperbarui salinan foto lama di penyimpanan. Perintah ini memeriksa kecocokan berkas dengan SHA-256 dan tidak mengubah isi database.

### 3. Menjalankan Aplikasi

```bash
npm run build
php artisan serve
```

Aplikasi tersedia di [http://localhost:8000](http://localhost:8000). Selama pengembangan, `npm run dev` dapat dijalankan di terminal terpisah untuk mengaktifkan fitur *Hot Module Replacement* (HMR) pada Vite.

## Integrasi Google OAuth dan Gemini

Login Google memerlukan klien OAuth jenis **Web application** di Google Cloud. Kredensial klien disimpan di `.env` melalui `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET`.

URI pengalihan di Google Cloud harus sama dengan nilai `GOOGLE_REDIRECT_URI` di `.env`. Dengan `APP_URL` bawaan, alamatnya adalah `http://localhost:8000/auth/google/callback`.

TemuIN menerima akun Google dari semua domain selama alamat emailnya sudah terverifikasi. Pengguna perlu mencantumkan nomor WhatsApp di profil sebelum membuat laporan atau mengirim pengajuan.

Asisten TemuIN menyediakan pencarian barang dan panduan dasar tanpa kunci API. Integrasi Gemini bersifat opsional dan memerlukan `GEMINI_API_KEY` di `.env`.

## Pengujian

Pengujian menggunakan [PHPUnit](phpunit.xml) dengan SQLite di memori dan memerlukan ekstensi PHP `pdo_sqlite` serta `gd`. Berkas `.env.testing` menyimpan konfigurasi pengujian secara terpisah dan cukup dibuat sekali.

```bash
cp .env.testing.example .env.testing
php artisan key:generate --env=testing
```

Seluruh tes dapat dijalankan dengan `php artisan test`.

## Referensi

[Rute web](routes/web.php) dan [rute API `/api/v1`](routes/api.php)

<details>
<summary>Sumber dan lisensi foto data contoh</summary>

Data contoh memuat 20 foto laporan dan 7 foto bukti. Tautan pada nama fotografer mengarah ke foto asli. Foto dari Pexels dan Unsplash mengikuti [Lisensi Pexels](https://www.pexels.com/license/) dan [Lisensi Unsplash](https://unsplash.com/license/). Foto dari Wikimedia Commons menggunakan [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/) atau berstatus domain publik sesuai keterangan pada halaman berkas.

### Foto laporan

| Barang | Fotografer | Sumber dan lisensi |
| --- | --- | --- |
| Botol minum | [Manie Rehman Yousaf](https://www.pexels.com/photo/sleek-black-eco-friendly-bamboo-insulated-bottle-35915132/) | Pexels |
| Charger laptop | [Dmitry G](https://commons.wikimedia.org/wiki/File:DELL-Dell_Charger.JPG) | Wikimedia Commons, domain publik |
| Dompet hitam | [Aleksandrs Karevs](https://www.pexels.com/photo/keys-beside-a-leather-wallet-15440419/) | Pexels |
| Dompet koin | [alleksana](https://www.pexels.com/photo/close-up-of-soft-bag-7670681/) dan [Engin Akyurt](https://www.pexels.com/photo/brown-knitted-textile-1487703/) untuk tekstur rajutan | Pexels |
| Earphone putih | [SimplyPops](https://commons.wikimedia.org/wiki/File:AirPods_4_ANC_and_case.jpg) | Wikimedia Commons, CC0 |
| Flashdisk, sisi depan | [MisterSanderson](https://commons.wikimedia.org/wiki/File:Sandisk_cruzer_micro_2GB.jpg) | Wikimedia Commons, domain publik |
| Headphone | [Malte Wingen](https://images.unsplash.com/photo-1505740420928-5e560c06d30e) | Unsplash |
| iPhone | [91 TAF](https://www.pexels.com/photo/a-smartphone-on-the-table-12741171/) | Pexels |
| Jaket biru tua | [YoussefTahoun](https://commons.wikimedia.org/wiki/File:Hoodie_m7agar.jpg) | Wikimedia Commons, CC0 |
| Kacamata | [charlesdeluvio](https://unsplash.com/photos/1-nx1QR5dTE) | Unsplash |
| Kalkulator | [www.Pixel.la Free Stock Photos](https://commons.wikimedia.org/wiki/File:Calculator-scientific_%2824218253912%29.jpg) | Wikimedia Commons, CC0 |
| Kartu mahasiswa | [Pavel Danilyuk](https://www.pexels.com/photo/white-and-blue-paper-printout-and-badge-on-gray-surface-8761749/) | Pexels |
| Kunci mobil | [Abdulvahap Demir](https://www.pexels.com/photo/black-plastic-car-key-11017012/) | Pexels |
| Kunci motor | [Ankit Rainloure](https://www.pexels.com/photo/close-up-of-motorcycle-key-on-wooden-surface-35785012/) | Pexels |
| Mouse | [Auris Studio](https://www.pexels.com/photo/close-up-photo-of-a-wireless-computer-mouse-14363329/) | Pexels |
| Payung | [Ravi Kant](https://www.pexels.com/photo/close-up-of-a-wet-blue-umbrella-on-stone-staircase-9055353/) | Pexels |
| Ransel abu-abu | [FOX](https://www.pexels.com/photo/gray-travel-bag-on-sofa-near-shabby-door-429529/) | Pexels |
| Ransel biru tua | [Sun-Lingyan](https://images.unsplash.com/photo-1553062407-98eeb64c6a62) | Unsplash |
| Smartwatch | [Mohamadreza Mohamadi](https://www.pexels.com/photo/round-black-analog-watch-on-top-of-a-book-3304170/) | Pexels |
| Tas selempang | [Ali Pli](https://www.pexels.com/photo/black-and-white-image-of-a-small-shoulder-bag-29234427/) | Pexels |

### Foto bukti pengajuan

| Isi foto | Fotografer | Sumber dan lisensi |
| --- | --- | --- |
| Bagian bawah adaptor | [Dmitry G](https://commons.wikimedia.org/wiki/File:DELL-DELL_Charger.JPG) | Wikimedia Commons, domain publik |
| Buku catatan dalam ransel abu-abu | [Arina Krasnikova](https://www.pexels.com/photo/black-notebook-near-pen-5951542/) | Pexels |
| Buku catatan dalam ransel biru tua | [Vie Studio](https://www.pexels.com/photo/black-notebook-beside-black-pen-on-white-table-8148585/) | Pexels |
| Flashdisk, sisi belakang | [MisterSanderson](https://commons.wikimedia.org/wiki/File:Sandisk_cruzer_micro_2GB_-_atr%C3%A1s.jpg) | Wikimedia Commons, domain publik |
| Smartwatch dengan tampilan analog | [MOHI SYED](https://www.pexels.com/photo/black-samsung-gear-displaying-05-55-on-white-surface-51011/) | Pexels |
| Smartwatch dengan tampilan digital | [Alan Quirván](https://www.pexels.com/photo/a-person-wearing-black-digital-watch-14541044/) | Pexels |
| Tas selempang biru tua | [Matt Fitz Gibaud](https://www.pexels.com/photo/fashionable-denim-bag-on-leather-couch-36202251/) | Pexels |

</details>
