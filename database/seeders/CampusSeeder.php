<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CampusSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (['Elektronik', 'Dompet & Kartu', 'Tas & Ransel', 'Kunci', 'Dokumen', 'Pakaian & Aksesori'] as $name) {
                Category::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]);
            }

            foreach ([
                'A1' => 'Gedung A1 (FT)',
                'A9' => 'Gedung A9 (FT)',
                'A10' => 'Gedung A10 (FT)',
                'C1' => 'Gedung C1 (FMIPA)',
                'E2' => 'Gedung E2 (FMIPA)',
                'G1' => 'Gedung G1 (FEB)',
                'G2' => 'Gedung G2 (FEB)',
                'G7' => 'Gedung G7 (FEB)',
                'I3' => 'Gedung I3 (FISIPOL)',
                'I5' => 'Gedung I5 (FISIPOL)',
                'K10' => 'Gedung K10 (Vokasi)',
                'FH' => 'Gedung Fakultas Hukum',
                'F5' => 'Food Court Ketintang (F5)',
                'MASJID-BM' => 'Masjid Baitul Makmur',
                'GEMA' => 'Gedung Gema Serbaguna',
                'PARKIR-KT' => 'Gedung Parkir Bertingkat',
                'BASKET-KT' => 'Lapangan Basket Ketintang',
                'UKM-KT' => 'Gedung UKM Ketintang',
                'GERBANG-U' => 'Gerbang Utama Ketintang',
                'GERBANG-S' => 'Gerbang Belakang Ketintang',
            ] as $code => $name) {
                Location::firstOrCreate(['code' => $code], ['name' => $name, 'slug' => Str::slug($name)]);
            }
        });
    }
}
