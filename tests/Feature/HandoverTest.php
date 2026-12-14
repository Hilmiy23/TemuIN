<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HandoverTest extends TestCase
{
    use RefreshDatabase;

    public function test_takedown_hides_contacts_and_stops_both_handover_actions(): void
    {
        $item = Item::factory()->found()->create(['status' => 'awaiting_handover']);
        $claim = Claim::factory()->approved()->for($item)->create();
        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.items.takedown', $item), ['reason' => 'Laporan sedang ditinjau.'])->assertSessionHasNoErrors();

        foreach ([$item->user, $claim->claimant] as $participant) {
            Sanctum::actingAs($participant);
            $this->getJson(route('api.claims.index'))->assertOk()
                ->assertJsonPath('data.0.contact', null)
                ->assertJsonPath('data.0.can_confirm', false)
                ->assertJsonPath('data.0.can_cancel', false);
            $this->patchJson(route('api.claims.confirm', $claim))->assertForbidden();
            $this->patchJson(route('api.claims.cancel', $claim), ['reason' => 'Tidak cocok.'])->assertForbidden();
        }
        $this->assertSame('awaiting_handover', $item->fresh()->status);
    }

    public function test_return_count_increases_only_after_receipt_and_not_for_manual_closure(): void
    {
        $admin = User::factory()->admin()->create();
        Item::factory()->resolved()->create();
        $item = Item::factory()->found()->create(['status' => 'awaiting_handover']);
        $claim = Claim::factory()->approved()->for($item)->create();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.returned', 0);
        $this->actingAs($claim->claimant)->patch(route('claims.confirm', $claim))->assertRedirect();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertViewHas('stats.returned', 1);
    }

    public function test_finder_must_send_private_photo_and_only_lost_item_owner_confirms_receipt(): void
    {
        $disk = Storage::fake('local');
        $item = Item::factory()->lost()->create();
        $owner = $item->user;
        $finder = User::factory()->create();
        $data = ['answer' => 'Ada stiker hitam pada bagian bawahnya.'];
        $url = route('items.show', $item);
        $this->actingAs($finder)->get($url)->assertSee('Kirim bukti penemuan');
        $this->post(route('claims.store', $item), $data)->assertSessionHasErrors('proof_photo');
        $this->post(route('claims.store', $item), $data + ['proof_photo' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHasNoErrors();
        $claim = $item->claims()->sole();
        $disk->assertExists($claim->proof_photo_path);
        $this->get($url)->assertSee('Menunggu keputusan pemilik')->assertDontSee('wa.me/');
        $this->actingAs($owner)->patch(route('claims.decide', $claim), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->get($url)->assertSee($finder->whatsappLink())->assertSee('Konfirmasi barang diterima');
        $this->patch(route('items.status', $item), ['status' => 'resolved'])->assertSessionHasErrors('status');
        $this->delete(route('items.destroy', $item))->assertForbidden();
        $this->actingAs($finder)->get($url)->assertSee($owner->whatsappLink())->assertDontSee('Konfirmasi barang diterima');
        $this->patch(route('claims.confirm', $claim))->assertForbidden();
        $this->actingAs(User::factory()->create())->get($url)->assertDontSee('wa.me/')->assertDontSee('Kirim bukti penemuan');
        $this->actingAs($owner)->patch(route('claims.confirm', $claim))->assertRedirect();
        $this->assertSame('resolved', $item->fresh()->status);
        $this->assertNotNull($item->fresh()->resolved_at);
        $this->get($url)->assertDontSee('wa.me/');
        $this->patch(route('claims.confirm', $claim))->assertForbidden();
    }

    public function test_found_item_claimant_can_confirm_receipt_via_api_and_contacts_expire(): void
    {
        $item = Item::factory()->found()->create();
        $owner = User::factory()->create();
        Sanctum::actingAs($owner);
        $id = $this->postJson(route('api.claims.store', $item), ['answer' => 'Bawahnya bertuliskan nama saya.'])
            ->assertCreated()->assertJsonPath('data.contact', null)->json('data.id');
        Sanctum::actingAs($item->user);
        $this->patchJson(route('api.claims.decide', $id), ['decision' => 'approve'])
            ->assertOk()->assertJsonPath('data.item.status', 'awaiting_handover')->assertJsonPath('data.contact.whatsapp', $owner->whatsapp);
        $this->patchJson(route('api.claims.confirm', $id))->assertForbidden();
        Sanctum::actingAs($owner);
        $this->patchJson(route('api.claims.confirm', $id))->assertOk()->assertJsonPath('data.contact', null)->assertJsonPath('data.item.status', 'resolved');
        $this->getJson(route('api.claims.index'))->assertJsonPath('data.0.contact', null);
    }

    public function test_participant_can_cancel_with_reason_without_erasing_approval_note(): void
    {
        $item = Item::factory()->found()->create(['status' => 'awaiting_handover']);
        $claim = Claim::factory()->approved()->for($item)->create(['decision_note' => 'Ciri sesuai.']);
        $url = route('api.claims.cancel', $claim);
        $data = ['reason' => 'Ternyata nomor seri berbeda.'];
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->patchJson($url, $data)->assertForbidden();
        Sanctum::actingAs($claim->claimant);
        $this->patchJson($url)->assertJsonValidationErrors('reason');
        $this->patchJson($url, $data)->assertOk()->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.decision_note', 'Ciri sesuai.')->assertJsonPath('data.cancellation_reason', $data['reason'])
            ->assertJsonPath('data.contact', null)->assertJsonPath('data.item.status', 'open');
        $this->assertNull($item->fresh()->resolved_at);
        $this->patchJson(route('api.claims.confirm', $claim))->assertForbidden();
        Sanctum::actingAs(User::factory()->create());
        $this->postJson(route('api.claims.store', $item), ['answer' => 'Nomor seri tercetak di belakang.'])->assertCreated();
    }

    public function test_old_pending_claim_waits_for_both_contacts(): void
    {
        $claim = Claim::factory()->create();
        $claim->claimant->update(['whatsapp' => null]);
        $this->actingAs($claim->item->user)->patch(route('claims.decide', $claim), ['decision' => 'approve'])->assertSessionHasErrors('decision');
        $this->assertTrue($claim->fresh()->isPending());
        $claim->claimant->update(['whatsapp' => '081223456789']);
        $this->patch(route('claims.decide', $claim), ['decision' => 'approve'])->assertSessionHasNoErrors();
        $this->assertTrue($claim->fresh()->isApproved());
    }
}
