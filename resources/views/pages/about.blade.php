@extends('layouts.app')
@section('title', 'Tentang TemuIN')

@section('content')
    <div class="page space-y-5 leading-relaxed">
        <h1>Tentang TemuIN</h1>
        <p>TemuIN membantu warga Universitas Negeri Surabaya mencari dan melaporkan barang di Kampus 1 Ketintang. Siapa pun bisa mencari barang berdasarkan ciri, nama tempat, atau kode gedung seperti A10.</p>
        <p>Pembuat laporan memeriksa jawaban dan bukti yang masuk. Admin menangani pengaduan tentang isi laporan.</p>
        <p>Setelah pengajuan disetujui, pemilik dan penemu bisa mengatur serah terima lewat WhatsApp. Pemilik mengonfirmasi penerimaan barang untuk menyelesaikan laporan.</p>
        <div class="flex flex-wrap gap-3">
            <a class="btn btn-primary" href="{{ route('home') }}">Cari barang</a>
            <a class="btn btn-outline" href="{{ route('pages.guide') }}">Baca panduan</a>
        </div>
    </div>
@endsection
