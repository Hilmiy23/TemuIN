<?php

namespace App\Console\Commands;

use App\Models\Claim;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Signature('demo:refresh-photos')]
#[Description('Perbarui salinan foto laporan dan bukti yang masih sama dengan data contoh lama.')]
class RefreshDemoPhotos extends Command
{
    private const PHOTOS = [
        'botol-minum' => '066cf15db0b3d3a4bc4d8eef55628539383a564f75842f58b14979c0d2819558',
        'dompet-hitam' => '8320ee677812c503cfd3092746e68db0146e778301dcee7891d0c5c9f3557758',
        'dompet-motif' => '3545fa53f196a339cd35f8c6f87383c3d53129bfd3c6dc5c010153f474d55618',
        'flashdisk' => '5b81db3aabfe7ae73cb181b4fe3ee762f50b5537d1d9801c7b2b9b1755f4e489',
        'iphone' => 'd76886f2c2a6d759778759c846c9f04eaa0d7234a541451cfb3a4e05de224b26',
        'kalkulator' => '16485b92da83762ed3dcf8fd672a1e3e4b99066c70d77bebbc3c949bbb6fec79',
        'kartu-mahasiswa' => '2b102fe28d4404d948609de640da4cbf5d9d43843e2a77482c935e34a7f864d2',
        'kunci-mobil' => '99c259d8782dbcb086438865e10cb795aa7362dee9d79ea32abaf227fee2a2ae',
        'kunci-motor' => '04258f13917a6c54f2af9045093a508377cdf9123c90ad107d81ee96bae08b0b',
        'mouse' => 'c02331eb72af86b134c71b2ea95f073690b7157953abc60788d6d92401a8cce3',
        'payung-biru' => '530fc1a3170a12d4746526b95cb91923fb256a6ca0e4cf7f640516e119a493f6',
        'ransel-abu' => 'e1262d75d332514ce6c98923960e83cd615b2505b8ee9460d27f5a22418b6125',
        'smartwatch' => '9fff7850d9a9993a4b28a6096605018ead323dc9e0249f1fefbb06cf1cd91a83',
        'tas-selempang' => 'd7903d6b8bfc6fb378a18ccdf08f0607fdd5714e751c0f8f9b8199a1a2819baf',
    ];

    private const PROOFS = [
        'e49e36cd51c5aceb8a8d4a85973844a1ed772ec8b9e637c39a4ad980b9c39e57' => 'charger-laptop',
        '1508306f086615a9eb74028484463f8dae0e999bfc6e80830376a1392f06e6cf' => 'flashdisk',
        '1bcbfdcaf3c98345e5637ba38f7b6744e46d33d0c108a3b26cf3b0ed33e634f8' => 'ransel-abu',
        '897457ac6f06fa8c5ed154f03b4a4ae058bd817b25b31636f1178c0afbe8e670' => 'ransel',
        '4ec6b3d38048b1fbd056e9cfaca8e24addcde3dde4c35db95809c94dd14b3720' => 'smartwatch-ersan',
        'fbc36bd93a444e4539f6b36058a1a40cf5fa8236aaee267565154da0d45ef1a4' => 'smartwatch-tedskuy',
        'c6d7bc5f56b1ac9b24a4a6421b3e5f88a7c151b0e7473bd0785572a9e8b129bd' => 'tas-selempang',
    ];

    public function handle(): void
    {
        $public = Storage::disk(config('filesystems.media_disk'));
        $private = Storage::disk('local');
        $updated = 0;

        foreach (self::PHOTOS as $name => $hash) {
            $path = "items/demo-{$name}.webp";
            if ($public->exists($path) && $public->checksum($path, ['checksum_algo' => 'sha256']) === $hash) {
                $this->replace($public, $path, "photos/{$name}.webp");
                $updated++;
            }
        }

        $paths = Claim::where('proof_photo_path', 'like', 'claims/%.webp')
            ->whereHas('claimant', fn ($users) => $users->where('role', 'demo')->where('email', 'like', '%@temuin.test'))
            ->whereHas('item', fn ($items) => $items->where('photo_path', 'like', 'items/demo-%.webp'))
            ->pluck('proof_photo_path');

        foreach ($paths as $path) {
            if (! $private->exists($path)) {
                continue;
            }
            $name = self::PROOFS[$private->checksum($path, ['checksum_algo' => 'sha256'])] ?? null;
            if ($name !== null) {
                $this->replace($private, $path, "proofs/{$name}.webp");
                $updated++;
            }
        }

        $this->info("Jumlah foto contoh yang diperbarui: {$updated}");
    }

    private function replace(FilesystemAdapter $disk, string $path, string $source): void
    {
        $data = File::get(database_path('seeders/'.$source));
        if ($disk instanceof LocalFilesystemAdapter) {
            $file = $disk->path($path);
            File::replace($file, $data, fileperms($file) & 0777);
        } elseif (! $disk->put($path, $data)) {
            throw new RuntimeException("Gagal memperbarui foto contoh {$source}.");
        }
    }
}
