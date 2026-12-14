@extends('layouts.app')
@section('title', 'Panduan')

@section('content')
    <div class="page">
        <h1>Cara mencari, melaporkan, dan mengambil barang</h1>
        <p class="mt-4">Anda bisa mencari barang tanpa masuk. Untuk membuat laporan, berkomentar, atau mengirim pengajuan, masuk dengan akun Google yang emailnya sudah terverifikasi. Lengkapi nama dan nomor WhatsApp Anda di profil.</p>
        <nav aria-label="Isi panduan" class="mt-4 flex flex-wrap gap-x-6 border-b border-line pb-3">
            <a class="link" href="#hilang">Saya kehilangan barang</a>
            <a class="link" href="#temuan">Saya menemukan barang</a>
            <a class="link" href="#klaim">Memeriksa pengajuan</a>
            <a class="link" href="#pengambilan">Serah terima</a>
        </nav>
        <section id="hilang" class="mt-7 space-y-3 leading-relaxed">
            <h2>Saya kehilangan barang</h2>
            <p>Buka <a class="font-bold text-found underline" href="{{ route('home', ['type' => 'found']) }}">Temuan</a> dan ketik nama atau ciri barang, misalnya “dompet hitam”. Tambahkan kode gedung seperti “earphone A10” atau pilih lokasi di Filter.</p>
            <p>Periksa tempat dan tanggal penemuan. Jika cocok, masuk lalu jawab pertanyaan penemu. Berikan ciri yang hanya Anda ketahui. Anda juga bisa menyertakan foto bukti.</p>
            <p>Belum ada yang cocok? Buat laporan kehilangan. Tulis pertanyaan tentang ciri yang bisa diperiksa penemu. Jangan tampilkan jawabannya di foto atau keterangan.</p>
            <a class="btn btn-outline" href="{{ route('items.create') }}">Buat laporan</a>
        </section>
        <section id="temuan" class="mt-8 space-y-3 border-t border-line pt-6 leading-relaxed">
            <h2>Saya menemukan barang</h2>
            <p>Periksa <a class="font-bold text-found underline" href="{{ route('home', ['type' => 'lost']) }}">laporan kehilangan</a>. Jika ada yang cocok, jawab pertanyaan pemilik, unggah foto barang, lalu pilih <strong>Kirim bukti penemuan</strong>. Foto wajib untuk pengajuan ini.</p>
            <p>Jika Anda hanya melihat barangnya, tulis waktu dan tempatnya di komentar. Jangan sertakan nomor telepon karena komentar bisa dibaca siapa saja.</p>
            <p>Untuk menerima klaim, buat laporan temuan. Pilih gedung atau fasilitas di Kampus 1 Ketintang, lalu tulis titik penemuan, misalnya “Lab RPL A100303, lantai 3”. Jelaskan tempat penitipan jika ada. Jika mengunggah foto, tutupi nomor identitas dan ciri yang ingin Anda tanyakan.</p>
            <div class="panel">
                <p class="font-bold">Contoh pertanyaan untuk pemilik dompet</p>
                <p class="mt-2">Apa warna lapisan dalam dompet dan apa isi saku kecilnya?</p>
            </div>
        </section>
        <section id="klaim" class="mt-8 space-y-3 border-t border-line pt-6 leading-relaxed">
            <h2>Memeriksa pengajuan</h2>
            <p>Setiap akun bisa mengirim satu pengajuan per laporan. Pantau hasilnya di <a class="font-bold text-found underline" href="{{ route('dashboard', ['tab' => 'klaim']) }}">Pengajuan saya</a>.</p>
            <p>Jika Anda yang membuat laporan, buka <a class="font-bold text-found underline" href="{{ route('dashboard', ['tab' => 'masuk']) }}">Pengajuan masuk</a>. Periksa jawaban dan foto bukti. Tolak jika cirinya berbeda. Jika Anda menyetujui satu pengajuan, pengajuan lain yang masih menunggu otomatis ditolak.</p>
            <h3 id="pengambilan">Serah terima</h3>
            <p>Setelah pengajuan disetujui, pilih <strong>Hubungi via WhatsApp</strong>. Sepakati waktu dan tempat bertemu di area kampus yang ramai.</p>
            <p>Setelah menerima barang, pemilik memilih <strong>Konfirmasi barang diterima</strong> untuk menyelesaikan laporan. Jika serah terima gagal, salah satu pihak bisa memilih <strong>Batalkan serah terima</strong> dan menulis alasannya. Laporan akan dibuka kembali.</p>
            <p>Nomor WhatsApp hanya terlihat oleh kedua pihak selama mengatur serah terima. Anda bisa memperbaruinya di <a class="font-bold text-found underline" href="{{ route('profile.edit') }}">Profil saya</a>.</p>
        </section>
        <section class="mt-8 space-y-3 border-t border-line pt-6 leading-relaxed">
            <h2>Ada masalah dengan laporan?</h2>
            <p>Masuk dan pilih <strong>Adukan laporan ini</strong> di bawah komentar. Pilih alasan dan beri keterangan untuk admin. Setiap akun bisa mengadukan satu laporan sekali.</p>
        </section>
    </div>
@endsection
