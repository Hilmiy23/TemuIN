<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use App\Notifications\ItemModerated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackendHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_reopen_item_with_approved_claim(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
        Claim::factory()->approved()->for($item)->for($claimant, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('items.status', $item), ['status' => 'open'])
            ->assertSessionHasErrors('status');

        $this->assertSame('resolved', $item->fresh()->status);
    }

    public function test_reopening_item_with_pending_claims_keeps_verification_status(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create(['status' => 'in_verification']);
        Claim::factory()->for($item)->for($claimant, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('items.status', $item), ['status' => 'open'])
            ->assertRedirect();

        $this->assertSame('in_verification', $item->fresh()->status);
    }

    public function test_admin_report_review_can_take_down_item_and_notify_owner(): void
    {
        Notification::fake();

        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $reporter = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $report = ItemReport::factory()->for($item)->for($reporter, 'reporter')->create();

        $this->actingAs($admin)
            ->patch(route('admin.reports.review', $report), [
                'action' => 'reviewed',
                'takedown' => true,
                'note' => 'Terbukti spam.',
            ])
            ->assertRedirect();

        $this->assertSame('reviewed', $report->fresh()->status);
        $this->assertTrue($item->fresh()->is_taken_down);
        Notification::assertSentTo($owner, ItemModerated::class);
    }

    public function test_duplicate_report_is_blocked(): void
    {
        $owner = User::factory()->create();
        $reporter = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'spam'])
            ->assertRedirect();

        $this->actingAs($reporter)
            ->post(route('reports.store', $item), ['reason' => 'spam'])
            ->assertForbidden();
    }

    public function test_api_comments_are_hidden_for_taken_down_item(): void
    {
        $item = Item::factory()->found()->create(['is_taken_down' => true]);

        $this->getJson('/api/v1/items/'.$item->id.'/comments')->assertNotFound();
    }

    public function test_deleting_item_removes_claim_proof_photos(): void
    {
        $private = Storage::fake('local');

        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create([
            'proof_photo_path' => 'claims/bukti.jpg',
        ]);
        $private->put($claim->proof_photo_path, 'foto');

        $this->actingAs($owner)
            ->delete(route('items.destroy', $item))
            ->assertRedirect();

        $private->assertMissing('claims/bukti.jpg');
        $this->assertDatabaseMissing('claims', ['id' => $claim->id]);
    }

    public function test_category_slug_collision_is_resolved(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Alat Tulis'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Alat-Tulis'])
            ->assertRedirect();

        $this->assertSame(2, Category::query()->count());
        $this->assertNotSame(
            Category::query()->where('name', 'Alat Tulis')->value('slug'),
            Category::query()->where('name', 'Alat-Tulis')->value('slug'),
        );
    }

    public function test_location_code_is_normalized_to_uppercase(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.locations.store'), [
                'name' => 'Gedung A',
                'code' => 'ga-1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('locations', ['name' => 'Gedung A', 'code' => 'GA-1']);
    }

    public function test_mark_all_notifications_read(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $owner->notify(new ItemModerated($item, false));

        $this->assertSame(1, $owner->unreadNotifications()->count());

        $this->actingAs($owner)
            ->post(route('notifications.read_all'))
            ->assertRedirect();

        $this->assertSame(0, $owner->fresh()->unreadNotifications()->count());
    }
}
