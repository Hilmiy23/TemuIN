<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Services\ClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class ClaimLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_report_update_rolls_back_all_claim_decisions(): void
    {
        $item = Item::factory()->found()->create(['status' => 'in_verification']);
        $claims = Claim::factory()->count(2)->for($item)->create();
        Item::updating(function (): void {
            throw new RuntimeException('Status laporan gagal disimpan.');
        });

        try {
            app(ClaimService::class)->decide($claims->first(), true, null);
            $this->fail('Penyimpanan status seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Status laporan gagal disimpan.', $exception->getMessage());
        }

        $this->assertSame(2, $item->pendingClaims()->count());
        $this->assertSame('in_verification', $item->fresh()->status);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_rejecting_a_claim_reopens_item_for_new_claims(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create(['status' => 'in_verification']);
        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('claims.decide', $claim), [
                'decision' => 'reject',
                'decision_note' => 'Ciri barang tidak cocok.',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $claim->fresh()->status);
        $this->assertSame('open', $item->fresh()->status);
        $this->assertNull($item->fresh()->resolved_at);

        $this->actingAs($other)
            ->post(route('claims.store', $item), [
                'answer' => 'Barang ini milik saya, ciri sesuai dengan deskripsi.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('claims', [
            'item_id' => $item->id,
            'claimant_id' => $other->id,
            'status' => 'pending',
        ]);
    }

    public function test_rejecting_one_of_two_pending_claims_keeps_item_in_verification(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create(['status' => 'in_verification']);
        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();
        Claim::factory()->for($item)->for($other, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('claims.decide', $claim), ['decision' => 'reject'])
            ->assertRedirect();

        $this->assertSame('in_verification', $item->fresh()->status);
    }

    public function test_claim_cannot_be_decided_after_item_is_taken_down(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create(['is_taken_down' => true]);
        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('claims.decide', $claim), ['decision' => 'approve'])
            ->assertForbidden();
    }

    public function test_claim_submission_marks_item_in_verification(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $this->actingAs($claimant)
            ->post(route('claims.store', $item), [
                'answer' => 'Ciri barang: ada stiker biru di sudut kanan.',
            ])
            ->assertRedirect();

        $this->assertSame('in_verification', $item->fresh()->status);
    }
}
