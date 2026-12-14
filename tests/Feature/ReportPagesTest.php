<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use App\Notifications\ClaimDecided;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_chat_assistant_has_a_named_floating_button_that_opens_its_dialog(): void
    {
        $response = $this->get(route('home'))->assertOk()
            ->assertSee('aria-label="Tanya asisten TemuIN"', false)
            ->assertSee('aria-haspopup="dialog"', false)
            ->assertSee('aria-controls="assistant-dialog"', false)
            ->assertSee('showModal()', false)
            ->assertSee('Tanya asisten</button>', false);

        $this->assertMatchesRegularExpression('/<button[^>]*aria-label="Tanya asisten TemuIN"[^>]*class="[^"]*fixed[^"]*"[^>]*>.*?<svg[^>]*aria-hidden="true"/s', $response->getContent());
        $this->assertSame(1, substr_count($response->getContent(), '<dialog id="assistant-dialog"'));
    }

    public function test_search_marks_the_selected_type_and_keeps_its_filters_when_returning_from_a_report(): void
    {
        $found = Item::factory()->found()->create(['title' => 'Dompet kulit']);
        $lost = Item::factory()->lost()->create(['title' => 'Dompet merah']);

        foreach (['' => 'Semua', 'lost' => 'Hilang', 'found' => 'Temuan'] as $type => $label) {
            $response = $this->get(route('home', ['type' => $type]))->assertOk();
            $this->assertMatchesRegularExpression('/<a [^>]*aria-current="page"[^>]*>\s*'.$label.'\s*<\/a>/', $response->getContent());
            if ($type) {
                $response->assertSee($type === 'found' ? $found->title : $lost->title)
                    ->assertDontSee($type === 'found' ? $lost->title : $found->title);
            }
        }

        $search = ['q' => 'Dompet', 'type' => 'found', 'location' => $found->location_id, 'sort' => 'oldest'];
        $this->get(route('home', $search))->assertSee(route('items.show', [$found] + $search));
        $search['page'] = 2;
        $this->get(route('items.show', [$found] + $search + ['extra' => 'ignored']))
            ->assertSee(route('home', $search));
    }

    public function test_only_uploaded_photos_appear_in_the_list_and_detail(): void
    {
        $disk = Storage::fake(config('filesystems.media_disk'));
        $disk->put('items/dompet-hitam.svg', '<svg/>');
        $disk->put('items/dompet.jpg', 'photo');
        $item = Item::factory()->found()->create(['photo_path' => 'items/dompet-hitam.svg']);
        $this->get('/')->assertDontSee('dompet-hitam.svg');
        $this->get(route('items.show', $item))->assertSee('Foto belum tersedia');

        $item->update(['photo_path' => 'items/dompet.jpg']);
        $this->get('/')->assertSee('items/dompet.jpg');
        $this->get(route('items.show', $item))->assertSee('items/dompet.jpg')->assertDontSee('Foto belum tersedia');
        $disk->delete('items/dompet.jpg');
        $this->get(route('items.show', $item))->assertSee('Foto belum tersedia');
    }

    public function test_a_saved_search_returns_to_the_first_page_if_the_last_result_disappears(): void
    {
        Item::factory()->found()->create(['title' => 'Dompet kulit']);
        $search = ['q' => 'Dompet', 'type' => 'found'];
        $this->get(route('home', $search + ['page' => 2]))->assertRedirect(route('home', $search));
        $this->get(route('home', $search))->assertOk()->assertSee('Dompet kulit');
    }

    public function test_other_people_can_claim_during_review_but_each_claimant_only_sees_their_own_answer(): void
    {
        $item = Item::factory()->found()->create(['status' => 'in_verification']);
        $claims = Claim::factory()->count(2)->for($item)->create();
        $url = route('items.show', $item);
        $this->get($url)->assertSee('Anda masih bisa mengajukan klaim')->assertDontSee($claims[0]->answer);
        $this->actingAs(User::factory()->create())->get($url)->assertSee('Ajukan klaim')->assertDontSee($claims[0]->answer);
        $this->actingAs($claims[0]->claimant)->get($url)->assertSee($claims[0]->answer)
            ->assertDontSee($claims[1]->answer)->assertDontSee('Ajukan klaim');
        $this->actingAs($item->user)->get($url)->assertSee('Pengajuan lain')->assertSee($claims[1]->answer);
        $this->get(route('dashboard', ['tab' => 'masuk']))->assertSee('2 pengajuan')->assertSee($url.'#klaim-masuk');
    }

    public function test_approved_claim_with_no_phone_and_a_later_takedown(): void
    {
        $item = Item::factory()->found()->resolved()->create();
        $item->user->update(['whatsapp' => null]);
        $claim = Claim::factory()->approved()->for($item)->create();
        $claim->claimant->notify(new ClaimDecided($claim, true));
        $this->actingAs($claim->claimant)->get(route('items.show', $item))
            ->assertSee('Klaim Anda disetujui')->assertSee('Serah terima selesai')->assertDontSee('wa.me/');
        $item->user->update(['whatsapp' => '081277776666']);
        $this->get(route('items.show', $item))->assertDontSee('081277776666')->assertDontSee('wa.me/');
        $item->update(['is_taken_down' => true]);
        $this->get(route('dashboard', ['tab' => 'klaim']))->assertDontSee(route('items.show', $item));
        $this->post(route('notifications.read', $claim->claimant->notifications()->first()))
            ->assertRedirect(route('dashboard', ['tab' => 'klaim']));
        $this->actingAs($item->user)->get(route('dashboard'))->assertSee('Diturunkan')->assertDontSee(route('items.show', $item));
        $this->get(route('items.show', $item))->assertNotFound();
    }

    public function test_a_second_complaint_is_not_offered(): void
    {
        $item = Item::factory()->lost()->create();
        $this->actingAs(User::factory()->create())->post(route('reports.store', $item), ['reason' => 'spam'])->assertRedirect();
        $this->get(route('items.show', $item))->assertDontSee(route('reports.store', $item));
    }

    public function test_an_older_unread_notification_can_be_handled_from_page_one_even_after_deletion(): void
    {
        $claim = Claim::factory()->approved()->create();
        $user = $claim->claimant;
        $user->notify(new ClaimDecided($claim, true));
        $old = $user->notifications()->first();
        $old->update(['created_at' => now()->subDay()]);
        for ($i = 0; $i < 20; $i++) {
            $user->notify(new ClaimDecided($claim, true));
        }
        $user->notifications()->whereKeyNot($old->id)->update(['read_at' => now()]);
        $this->actingAs($user)->get(route('notifications.index'))->assertSee('Tandai semua dibaca');
        $claim->item->delete();
        $this->post(route('notifications.read', $old))->assertRedirect(route('dashboard', ['tab' => 'klaim']));
        $this->assertTrue($old->fresh()->read());
    }

    public function test_a_stale_decision_by_the_finder_leads_back_to_the_actual_result(): void
    {
        $claim = Claim::factory()->approved()->create();
        $url = route('claims.decide', $claim);
        $this->actingAs($claim->item->user)->patch($url, ['decision' => 'reject'])
            ->assertRedirect(route('items.show', $claim->item).'#pengajuan-'.$claim->id);
        $this->assertTrue($claim->fresh()->isApproved());
        $this->actingAs($claim->claimant)->patch($url, ['decision' => 'reject'])->assertForbidden();
    }
}
