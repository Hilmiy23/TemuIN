<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $seen = [];
            foreach (DB::table('users')->whereNotNull('whatsapp')->lazyById() as $user) {
                $number = preg_replace('/^\+?62/', '0', trim($user->whatsapp));
                if ($number !== '' && (! preg_match('/^08[0-9]{7,12}$/', $number) || isset($seen[$number]))) {
                    throw new RuntimeException("Periksa format atau duplikasi WhatsApp pada akun ID {$user->id} sebelum migrasi.");
                }
                $seen[$number] = true;
                DB::table('users')->where('id', $user->id)->update(['whatsapp' => $number ?: null]);
            }

            $reports = DB::table('items')->where('type', 'lost')
                ->where(fn ($query) => $query->whereNull('verification_question')->orWhere('verification_question', ''));
            foreach ($reports->lazyById() as $report) {
                $title = mb_strtolower($report->title);
                $question = match (true) {
                    str_contains($title, 'ransel') => 'Apa isi kantong utama ransel saat Anda menemukannya?',
                    str_contains($title, 'kunci') => 'Berapa jumlah anak kunci dan apa tanda pada kepala kuncinya?',
                    str_contains($title, 'jaket') => 'Apa ukuran yang tertulis di label bagian dalam jaket?',
                    str_contains($title, 'charger') => 'Apa merek adaptor dan bagaimana bentuk ujung kabelnya?',
                    str_contains($title, 'dompet') => 'Apa warna lapisan dalam dan apa isi dompetnya?',
                    str_contains($title, 'flashdisk') => 'Apa tanda pada sisi belakang flashdisk?',
                    str_contains($title, 'iphone') => 'Seperti apa casing dan gambar pada layar kuncinya?',
                    default => 'Di titik mana Anda menemukan barang ini dan apa ciri yang tidak terlihat di laporan?',
                };
                DB::table('items')->where('id', $report->id)->update(['verification_question' => $question]);
            }
            DB::table('items')->where('title', 'Flashdisk 32GB berisi file tugas akhir')
                ->where('description', 'Flashdisk SanDisk 32GB warna abu-abu gelap berisi file tugas akhir dan presentasi. Tertinggal di meja baca perpustakaan FEB. Mohon jangan diformat jika menemukan.')
                ->update(['description' => 'Flashdisk SanDisk 32GB warna abu-abu gelap berisi file tugas akhir. Tertinggal di meja baca perpustakaan FEB. Mohon jangan diformat jika menemukan.']);
        });

        Schema::table('users', fn (Blueprint $table) => $table->unique('whatsapp'));
        Schema::table('claims', function (Blueprint $table): void {
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('claims', fn (Blueprint $table) => $table->dropColumn(['cancellation_reason', 'cancelled_at']));
        Schema::table('users', fn (Blueprint $table) => $table->dropUnique(['whatsapp']));
    }
};
