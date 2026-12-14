<?php

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ItemService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data, ?UploadedFile $photo = null): Item
    {
        $photoPath = $photo?->store('items', config('filesystems.media_disk'));

        try {
            $item = DB::transaction(fn (): Item => $user->items()->create([
                'category_id' => $data['category_id'],
                'location_id' => $data['location_id'],
                'type' => $data['type'],
                'title' => $data['title'],
                'specific_location' => $data['specific_location'],
                'incident_date' => $data['incident_date'],
                'description' => $data['description'],
                'photo_path' => $photoPath,
                'verification_question' => $data['verification_question'],
                'status' => 'open',
            ]));
        } catch (Throwable $exception) {
            $this->deleteFile($photoPath);

            throw $exception;
        }

        return $item->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Item $item, array $data, ?UploadedFile $photo = null): Item
    {
        $oldPhoto = $item->photo_path;
        $newPhoto = $photo?->store('items', config('filesystems.media_disk'));

        if (filled($newPhoto)) {
            $data['photo_path'] = $newPhoto;
        }

        try {
            DB::transaction(fn () => $item->update($data));
        } catch (Throwable $exception) {
            $this->deleteFile($newPhoto);

            throw $exception;
        }

        if (filled($newPhoto) && filled($oldPhoto)) {
            $this->deleteFile($oldPhoto);
        }

        return $item->refresh();
    }

    public function delete(Item $item): void
    {
        $itemPhoto = $item->photo_path;
        $proofPhotos = $item->claims()
            ->whereNotNull('proof_photo_path')
            ->pluck('proof_photo_path')
            ->all();

        DB::transaction(fn () => $item->delete());

        $this->deleteFile($itemPhoto);

        Storage::disk('local')->delete($proofPhotos);
    }

    public function changeStatus(Item $item, string $status): Item
    {
        return DB::transaction(function () use ($item, $status): Item {
            $item = Item::lockForUpdate()->findOrFail($item->id);
            if ($item->awaitingHandover() || $item->approvedClaim()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Setelah pengajuan disetujui, status mengikuti serah terima barang.',
                ]);
            }

            if ($item->pendingClaims()->exists()) {
                if ($status !== 'open') {
                    throw ValidationException::withMessages(['status' => 'Periksa semua pengajuan sebelum menutup laporan.']);
                }
                $status = 'in_verification';
            }

            $item->update([
                'status' => $status,
                'resolved_at' => $status === 'resolved' ? now() : null,
            ]);

            return $item;
        });
    }

    /**
     * @return Collection<int, Item>
     */
    public function similarItems(Item $item, int $limit = 3): Collection
    {
        return Item::query()
            ->similarTo($item)
            ->with(['category', 'location'])
            ->limit($limit)
            ->get();
    }

    private function deleteFile(?string $path): void
    {
        if (filled($path)) {
            Storage::disk(config('filesystems.media_disk'))->delete($path);
        }
    }
}
