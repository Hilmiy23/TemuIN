<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use Database\Seeders\CampusSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CampusSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_building_codes_are_distinct_in_web_api_and_assistant_results(): void
    {
        foreach (['A1' => 'Charger merah', 'A10' => 'Charger hitam'] as $code => $title) {
            $location = Location::factory()->create(['name' => "Gedung {$code} (FT)", 'code' => $code]);
            Item::factory()->found()->for($location)->create(['title' => $title, 'specific_location' => "Lorong {$code}"]);
        }

        $this->get('/?q=A1')->assertSee('Charger merah')->assertDontSee('Charger hitam');
        $this->getJson('/api/v1/items?q=charger%20a10')->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Charger hitam');
        $this->getJson('/api/v1/items?q=Lorong')->assertJsonCount(2, 'data');

        config(['services.gemini.api_key' => 'test-key']);
        Http::fake(fn () => Http::response([], 429));
        $reply = $this->postJson(route('assistant.chat'), ['message' => 'Ada charger di Gedung A10?'])->assertOk()->json('reply');
        $this->assertStringContainsString('Charger hitam', $reply);
        $this->assertStringNotContainsString('Charger merah', $reply);
        Http::assertSent(fn (Request $request) => str_contains($request->body(), 'Charger hitam')
            && ! str_contains($request->body(), 'Charger merah'));
    }

    public function test_offline_assistant_understands_local_names_without_matching_unrelated_reports(): void
    {
        config(['services.gemini.api_key' => null]);
        $location = Location::factory()->create(['name' => 'Gedung G7 (FEB)', 'code' => 'G7']);
        Item::factory()->found()->for($location)->create(['title' => 'Headphone hitam']);
        Item::factory()->found()->create(['title' => 'Headphone merah']);
        $reply = $this->postJson(route('assistant.chat'), ['message' => 'Ada headphone di perpus FEB?'])->assertOk()->json('reply');
        $this->assertStringContainsString('Headphone hitam', $reply);
        $this->assertStringNotContainsString('Headphone merah', $reply);
    }

    public function test_building_codes_and_facility_nicknames_work_without_losing_literal_matches(): void
    {
        $this->seed(CampusSeeder::class);
        foreach (['GEMA', 'PARKIR-KT', 'F5', 'A10'] as $code) {
            $place = Location::where('code', $code)->sole();
            Item::factory()->found()->for($place)->create(['title' => 'Tas di '.$place->name]);
        }
        Item::factory()->found()->create(['title' => 'Sepatu tertinggal di kantin']);

        $this->getJson('/api/v1/items?q=GSG')->assertJsonCount(1, 'data')->assertJsonPath('data.0.location.code', 'GEMA');
        $this->getJson('/api/v1/items?q=parkiran%20bertingkat')->assertJsonCount(1, 'data')->assertJsonPath('data.0.location.code', 'PARKIR-KT');
        $this->getJson('/api/v1/items?q=kantin')->assertJsonCount(2, 'data');
        Location::where('code', 'A1')->delete();
        $this->getJson('/api/v1/items?q=A1')->assertJsonCount(0, 'data');
    }
}
