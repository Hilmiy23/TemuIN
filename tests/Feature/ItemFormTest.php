<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_lost_report_requires_and_saves_a_question(): void
    {
        $item = Item::factory()->lost()->create();
        $data = $item->only(['type', 'category_id', 'location_id', 'specific_location', 'title']);
        $data += ['incident_date' => today()->toDateString(), 'description' => 'Terakhir terlihat di depan ruang baca.'];
        $this->actingAs($item->user)->post(route('items.store'), $data)->assertSessionHasErrors('verification_question');
        $data['verification_question'] = 'Apa isi saku utama tas?';
        $this->post(route('items.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('items', ['type' => 'lost', 'verification_question' => $data['verification_question']]);
    }

    public function test_type_must_be_chosen_and_cannot_be_changed_by_the_author_or_admin(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $this->actingAs($owner)->get(route('items.create'))->assertSee('Apa yang terjadi?')->assertDontSee(' checked', false);
        foreach (['lost', 'found'] as $type) {
            $item = Item::factory()->for($owner)->create(['type' => $type]);
            foreach (['items.edit' => $owner, 'admin.items.edit' => $admin] as $route => $editor) {
                $page = $this->actingAs($editor)->get(route($route, $item))->assertOk()->assertDontSee('type="radio"', false);
                $page->assertSee('name="verification_question"', false);
            }
        }
    }

    public function test_failed_found_report_preserves_input_and_an_edit_keeps_the_existing_photo(): void
    {
        $item = Item::factory()->found()->create(['photo_path' => 'items/old.jpg']);
        $data = $item->only(['type', 'category_id', 'location_id', 'specific_location', 'title']);
        $data += ['incident_date' => today()->toDateString(), 'description' => str_repeat('a', 19), 'verification_question' => str_repeat('b', 9)];
        $this->actingAs($item->user)->from(route('items.create'))->post(route('items.store'), $data)
            ->assertSessionHasErrors(['description', 'verification_question']);
        $this->get(route('items.create'))->assertSee($data['title'])->assertSee('Tulis sedikitnya 20 karakter');
        $data['description'] .= 'a';
        $data['verification_question'] .= '?';
        $data['type'] = 'lost';
        $this->patch(route('items.update', $item), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('items', ['id' => $item->id, 'type' => 'found', 'photo_path' => 'items/old.jpg', 'description' => $data['description']]);
    }
}
