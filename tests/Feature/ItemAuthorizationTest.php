<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use App\Notifications\ItemModerated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ItemAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_catalog_and_item_detail(): void
    {
        $item = Item::factory()->found()->create();

        $this->get('/')->assertOk();
        $this->get(route('items.show', $item))->assertOk()->assertSee($item->title);
    }

    public function test_home_lists_active_lost_and_found_reports(): void
    {
        Item::factory()->lost()->create(['title' => 'Dompet hilang di perpustakaan']);
        Item::factory()->found()->create(['title' => 'Payung ditemukan di lobi']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dompet hilang di perpustakaan')
            ->assertSee('Payung ditemukan di lobi');
    }

    public function test_admin_can_mark_lost_item_as_found(): void
    {
        $admin = User::factory()->admin()->create();
        $item = Item::factory()->lost()->create();

        $this->actingAs($admin)
            ->patch(route('items.status', $item), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame('resolved', $item->fresh()->status);
        $this->assertNotNull($item->fresh()->resolved_at);
    }

    public function test_admin_can_filter_resolved_reports_from_sudah_ditemukan_tab(): void
    {
        $admin = User::factory()->admin()->create();
        Item::factory()->lost()->resolved()->create(['title' => 'Dompet sudah ditemukan']);
        Item::factory()->lost()->create(['title' => 'Dompet masih hilang']);

        $this->actingAs($admin)
            ->get(route('admin.items.index', ['status' => 'resolved']))
            ->assertOk()
            ->assertSee('Sudah ditemukan')
            ->assertSee('Dompet sudah ditemukan')
            ->assertDontSee('Dompet masih hilang');
    }

    public function test_ticket_code_is_hidden_from_item_detail(): void
    {
        $item = Item::factory()->lost()->create();

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertDontSee($item->ticketCode());
    }

    public function test_home_hides_completed_reports(): void
    {
        Item::factory()->lost()->create(['title' => 'Dompet aktif belum selesai']);
        Item::factory()->lost()->resolved()->create(['title' => 'Dompet sudah selesai']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Dompet aktif belum selesai')
            ->assertDontSee('Dompet sudah selesai');
    }

    public function test_item_without_photo_shows_text_placeholder(): void
    {
        $item = Item::factory()->found()->create(['photo_path' => null]);

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('Foto belum tersedia')
            ->assertDontSee('item-placeholder.svg');
    }

    public function test_non_owner_cannot_delete_item(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $other = User::factory()->create();

        $this->actingAs($other)
            ->delete(route('items.destroy', $item))
            ->assertForbidden();

        $this->assertModelExists($item);
    }

    public function test_owner_can_update_item_status(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->lost()->for($owner)->create();

        $this->actingAs($owner)
            ->get(route('items.show', $item))
            ->assertOk()
            ->assertSee('Tandai sudah ditemukan');

        $this->actingAs($owner)
            ->patch(route('items.status', $item), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertSame('resolved', $item->fresh()->status);
        $this->assertNotNull($item->fresh()->resolved_at);
    }

    public function test_admin_can_take_down_item_and_notify_owner(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $this->actingAs($admin)
            ->patch(route('admin.items.takedown', $item), [
                'reason' => 'Konten melanggar aturan kampus dan perlu ditinjau.',
            ])
            ->assertRedirect();

        $this->assertTrue($item->fresh()->is_taken_down);
        Notification::assertSentTo($owner, ItemModerated::class);
    }

    public function test_taken_down_item_is_hidden_from_public(): void
    {
        $item = Item::factory()->found()->create(['is_taken_down' => true]);

        $this->get(route('items.show', $item))->assertNotFound();
    }

    public function test_regular_user_cannot_access_admin_panel(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }
}
