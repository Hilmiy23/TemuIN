<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Claim;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_list_and_read_items(): void
    {
        $item = Item::factory()->found()->create();

        $this->getJson('/api/v1/items')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['id', 'ticket_code', 'type', 'title', 'status', 'photo_url'],
                ],
            ]);

        $this->getJson('/api/v1/items/'.$item->id)
            ->assertOk()
            ->assertJsonPath('data.id', $item->id)
            ->assertJsonPath('data.ticket_code', $item->ticketCode());
    }

    public function test_creating_item_requires_authentication(): void
    {
        $this->postJson('/api/v1/items', [])->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_item(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $location = Location::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/items', [
            'type' => 'found',
            'title' => 'Dompet hitam di kantin',
            'category_id' => $category->id,
            'location_id' => $location->id,
            'specific_location' => 'Meja kantin dekat kasir',
            'incident_date' => now()->toDateString(),
            'description' => 'Dompet kulit hitam berisi kartu mahasiswa dan uang tunai.',
            'verification_question' => 'Sebutkan nama pada kartu mahasiswa di dalam dompet.',
        ])->assertCreated()->assertJsonPath('data.title', 'Dompet hitam di kantin');

        $this->assertDatabaseHas('items', ['user_id' => $user->id, 'title' => 'Dompet hitam di kantin']);
    }

    public function test_public_item_payload_never_contains_whatsapp(): void
    {
        $owner = User::factory()->create(['whatsapp' => '081299998888']);
        $item = Item::factory()->found()->for($owner)->create();

        $response = $this->getJson('/api/v1/items/'.$item->id)->assertOk();

        $this->assertStringNotContainsString('081299998888', $response->getContent());
        $this->assertStringNotContainsString('whatsapp', $response->getContent());
    }

    public function test_claim_contact_is_only_exposed_to_participants(): void
    {
        $owner = User::factory()->create(['whatsapp' => '081211112222']);
        $claimant = User::factory()->create(['whatsapp' => '081233334444']);
        $stranger = User::factory()->create();
        $item = Item::factory()->found()->for($owner)->create(['status' => 'awaiting_handover']);

        Claim::factory()->approved()->for($item)->for($claimant, 'claimant')->create();

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/claims')
            ->assertOk()
            ->assertJsonPath('data.0.contact.whatsapp', '081233334444');

        Sanctum::actingAs($stranger);
        $this->getJson('/api/v1/claims')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_meta_endpoint_returns_categories_and_locations(): void
    {
        Category::factory()->count(2)->create();
        Location::factory()->count(3)->create();

        $this->getJson('/api/v1/meta')
            ->assertOk()
            ->assertJsonFragment(['value' => 'awaiting_handover', 'label' => 'Menunggu serah terima'])
            ->assertJsonCount(2, 'categories')
            ->assertJsonCount(3, 'locations');
    }
}
