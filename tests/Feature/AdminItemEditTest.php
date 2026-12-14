<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminItemEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_edit_page(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->found()->create(['title' => 'Dompet biru']);

        $this->actingAs($admin)
            ->get(route('admin.items.edit', $item))
            ->assertOk()
            ->assertSee('Dompet biru')
            ->assertSee('Ubah laporan');
    }

    public function test_admin_can_update_item_details(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();
        $item = Item::factory()->found()->create([
            'title' => 'Judul lama',
            'description' => str_repeat('Deskripsi lama yang cukup panjang. ', 2),
            'incident_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.items.update', $item), [
                'title' => 'Dompet biru di perpustakaan',
                'category_id' => $category->id,
                'location_id' => $location->id,
                'specific_location' => 'Meja baca lantai 2 dekat jendela',
                'incident_date' => now()->toDateString(),
                'description' => str_repeat('Deskripsi baru yang sudah diperbarui admin. ', 2),
                'verification_question' => 'Sebutkan warna dompet dan isi kantongnya.',
            ])
            ->assertRedirect(route('admin.items.index'))
            ->assertSessionHasNoErrors();

        $item->refresh();

        $this->assertSame('Dompet biru di perpustakaan', $item->title);
        $this->assertSame($category->id, $item->category_id);
        $this->assertSame($location->id, $item->location_id);
        $this->assertSame('Meja baca lantai 2 dekat jendela', $item->specific_location);
        $this->assertSame('Sebutkan warna dompet dan isi kantongnya.', $item->verification_question);
    }

    public function test_admin_can_replace_item_photo(): void
    {
        Storage::fake(config('filesystems.media_disk'));

        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lost()->create([
            'photo_path' => 'items/lama.jpg',
            'incident_date' => now()->subDay()->toDateString(),
            'description' => str_repeat('Deskripsi lama yang cukup panjang. ', 2),
        ]);
        Storage::disk(config('filesystems.media_disk'))->put('items/lama.jpg', 'foto lama');

        $this->actingAs($admin)
            ->patch(route('admin.items.update', $item), [
                'title' => $item->title,
                'category_id' => $item->category_id,
                'location_id' => $item->location_id,
                'specific_location' => $item->specific_location,
                'incident_date' => now()->toDateString(),
                'description' => str_repeat('Deskripsi baru yang sudah diperbarui admin. ', 2),
                'verification_question' => 'Apa ciri lain pada barang ini?',
                'photo' => UploadedFile::fake()->image('baru.jpg', 800, 600),
            ])
            ->assertRedirect(route('admin.items.index'))
            ->assertSessionHasNoErrors();

        $newPath = $item->fresh()->photo_path;

        $this->assertNotSame('items/lama.jpg', $newPath);
        Storage::disk(config('filesystems.media_disk'))->assertMissing('items/lama.jpg');
        Storage::disk(config('filesystems.media_disk'))->assertExists($newPath);
    }

    public function test_non_admin_cannot_edit_item(): void
    {
        $user = User::factory()->create();
        $item = Item::factory()->found()->create();

        $this->actingAs($user)
            ->get(route('admin.items.edit', $item))
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('admin.items.update', $item), [
                'title' => 'Diubah',
                'category_id' => $item->category_id,
                'location_id' => $item->location_id,
                'specific_location' => $item->specific_location,
                'incident_date' => $item->incident_date->toDateString(),
                'description' => str_repeat('Percobaan ubah oleh non-admin. ', 2),
                'verification_question' => $item->verification_question,
            ])
            ->assertForbidden();

        $this->assertNotSame('Diubah', $item->fresh()->title);
    }

    public function test_guest_is_redirected_from_admin_edit(): void
    {
        $item = Item::factory()->found()->create();

        $this->get(route('admin.items.edit', $item))
            ->assertRedirect(route('login'));
    }
}
