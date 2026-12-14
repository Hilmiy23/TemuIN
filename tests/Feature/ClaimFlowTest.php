<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ClaimDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClaimFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_whatsapp_is_never_exposed_on_public_item_page(): void
    {
        $owner = User::factory()->create(['whatsapp' => '081299998888']);
        $item = Item::factory()->found()->for($owner)->create();

        $this->get(route('items.show', $item))
            ->assertOk()
            ->assertDontSee('081299998888');
    }

    public function test_claim_approval_starts_handover_and_rejects_other_claims(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $other = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();
        $otherClaim = Claim::factory()->for($item)->for($other, 'claimant')->create();

        $this->actingAs($owner)
            ->patch(route('claims.decide', $claim), [
                'decision' => 'approve',
                'decision_note' => 'Jawaban cocok dengan ciri barang.',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $claim->fresh()->status);
        $this->assertSame('rejected', $otherClaim->fresh()->status);
        $this->assertSame('awaiting_handover', $item->fresh()->status);
        $this->assertNull($item->fresh()->resolved_at);

        Notification::assertSentTo($claimant, ClaimDecided::class);
        Notification::assertSentTo($other, ClaimDecided::class);
    }

    public function test_contact_is_visible_only_after_approval_and_only_to_participants(): void
    {
        $owner = User::factory()->create(['whatsapp' => '081211112222']);
        $claimant = User::factory()->create(['whatsapp' => '081233334444']);
        $stranger = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();

        $this->assertNull($claim->contactFor($owner));

        $claim->update(['status' => 'approved', 'decided_at' => now()]);
        $item->update(['status' => 'awaiting_handover']);
        $claim->refresh()->load(['item', 'claimant']);

        $this->assertSame('081233334444', $claim->contactFor($owner)['whatsapp']);
        $this->assertSame('081211112222', $claim->contactFor($claimant)['whatsapp']);
        $this->assertNull($claim->contactFor($stranger));
    }

    public function test_non_owner_cannot_decide_claim(): void
    {
        $owner = User::factory()->create();
        $claimant = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();
        $claim = Claim::factory()->for($item)->for($claimant, 'claimant')->create();

        $this->actingAs($claimant)
            ->patch(route('claims.decide', $claim), ['decision' => 'approve'])
            ->assertForbidden();
    }

    public function test_user_cannot_claim_their_own_item(): void
    {
        $owner = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create();

        $this->actingAs($owner)
            ->post(route('claims.store', $item), [
                'answer' => 'Ini barang saya sendiri dan seharusnya ditolak.',
            ])
            ->assertForbidden();
    }
}
