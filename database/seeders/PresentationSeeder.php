<?php

namespace Database\Seeders;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\ItemService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

class PresentationSeeder extends Seeder
{
    public function __construct(private ClaimService $claims) {}

    /**
     * @param  array<string, User>  $users
     * @param  array<string, Item>  $items
     */
    public function run(ItemService $itemService, array $users, array $items): void
    {
        $this->submit($items['dompet-hitam'], $users['khfi'], 42,
            'Lapisan dalamnya cokelat tua. Di saku kecil ada dua koin dan karcis parkir.');
        $this->submit($items['ransel-abu'], $users['kaka'], 58,
            'Buku catatannya bersampul hitam dengan karet hijau terang. Ada pulpen hitam di sebelahnya.', 'ransel-abu');
        $this->submit($items['flashdisk'], $users['tedskuy'], 83,
            'Di belakang ada tulisan TA-2 dengan spidol hitam. Saya temukan di dekat komputer petugas.', 'flashdisk');
        $this->submit($items['headphone'], $users['ersan'], 38,
            'Ada stiker bintang kecil di bagian dalam bando. Bantalan kiri mengelupas di bagian bawah.');
        $this->submit($items['headphone'], $users['tedskuy'], 67,
            'Ada inisial T di bagian dalam bando. Bantalan kanan mulai mengelupas.');

        $watch = $this->submit($items['smartwatch'], $users['ersan'], 52,
            'Jamnya menampilkan angka digital putih sampai hitungan detik. Ada goresan di dekat pengait tali.', 'smartwatch-ersan');
        $this->submit($items['smartwatch'], $users['tedskuy'], 69,
            'Layarnya biru dengan jarum jam berwarna putih. Ada dua titik tinta di balik tali.', 'smartwatch-tedskuy');
        $this->decide($watch, true, 'Tampilan digital dan goresan di talinya cocok. Kita bisa bertemu di A9.');

        $calculator = $this->submit($items['kalkulator'], $users['kaka'], 95,
            'Ada tulisan Kelas B di bagian dalam penutup dan stiker oranye di belakang kalkulator.');
        $this->decide($calculator, true, 'Tulisan dan stikernya sesuai. Saya bisa membawa kalkulator ke C1.');

        $umbrella = $this->submit($items['payung-biru'], $users['ersan'], 31,
            'Ada goresan panjang di gagang payung. Di bagian dalam sarungnya tertulis inisial ER.');
        $umbrella = $this->decide($umbrella, true, 'Ciri payungnya cocok. Kita bertemu di lobi A1, ya.');
        $this->finish($umbrella, $users['ersan']);

        $charger = $this->submit($items['charger-laptop'], $users['kaka'], 76,
            'Ada bekas stiker berbentuk persegi tepat di atas logo Dell.', 'charger-laptop');
        $charger = $this->decide($charger, true, 'Benar, saya baru melepas stikernya minggu lalu.');
        $this->finish($charger, $users['ersan']);

        $backpack = $this->submit($items['ransel'], $users['fuad'], 114,
            'Sampul bukunya bermotif not balok. Di sampingnya ada pulpen hitam.', 'ransel');
        $backpack = $this->decide($backpack, true, 'Itu buku catatan musik saya. Terima kasih sudah menyimpan tasnya.');
        $this->finish($backpack, $users['ersan']);

        $bag = $this->submit($items['tas-selempang'], $users['fuad'], 48,
            'Ada kabel putih di saku depan dan ritsletingnya agak macet di ujung.', 'tas-selempang');
        $bag = $this->decide($bag, true, 'Isi sakunya cocok. Saya akan cek langsung setelah kelas.');
        $this->finish($bag, $users['khfi'], 'Setelah saya cek, tas ini berwarna biru tua dan ukurannya lebih kecil dari tas saya.');

        $card = $this->submit($items['kartu-mahasiswa'], $users['ersan'], 34,
            'Di belakang tempat kartu ada stiker hijau bergambar daun. Saya terakhir memakainya di lorong A1.');
        $card = $this->decide($card, true, 'Stikernya sesuai. Nanti kita cocokkan nama di kartu saat bertemu.');
        $this->finish($card, $users['kaka'], 'Nama pada kartu berbeda dengan nama pengaju saat kami bertemu.');

        $glasses = $this->submit($items['kacamata'], $users['ersan'], 26,
            'Tempatnya cokelat dengan tulisan R di dekat engsel.');
        $this->decide($glasses, false, 'Warna dan tulisan pada tempat kacamata berbeda.');
        $earphones = $this->submit($items['earphone-putih'], $users['fuad'], 56,
            'Ada goresan kecil di sudut kanan belakang kotaknya. Saya pakai saat praktikum.');
        $this->decide($earphones, false, 'Tidak ada goresan di sudut yang disebutkan.');

        $mouse = $items['mouse'];
        Carbon::withTestNow($mouse->created_at->addHours(2), fn () => $itemService->changeStatus($mouse, 'closed'));
    }

    private function submit(Item $item, User $user, int $minutes, string $answer, ?string $proof = null): Claim
    {
        $data = ['answer' => $answer];
        if ($proof !== null) {
            $data['proof_photo'] = new UploadedFile(__DIR__."/proofs/{$proof}.webp", "{$proof}.webp", 'image/webp', test: true);
        }

        return Carbon::withTestNow($item->created_at->addMinutes($minutes), fn () => $this->claims->submit($item, $user, $data));
    }

    private function decide(Claim $claim, bool $approve, string $note): Claim
    {
        return Carbon::withTestNow($claim->created_at->addMinutes(35), fn () => $this->claims->decide($claim, $approve, $note));
    }

    private function finish(Claim $claim, User $actor, ?string $reason = null): void
    {
        Carbon::withTestNow($claim->decided_at->addMinutes(80), fn () => $this->claims->finishHandover($claim, $actor, $reason));
    }
}
