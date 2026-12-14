<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.fallback_model' => 'gemini-3.1-flash-lite',
            'services.gemini.timeout' => 10,
        ]);
    }

    public function test_assistant_returns_gemini_reply(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'Coba cek katalog di bagian Hilang.']]]],
                ],
            ]),
        ]);

        $this->postJson(route('assistant.chat'), ['message' => 'Bagaimana cara mencari barang hilang?'])
            ->assertOk()
            ->assertJson(['reply' => 'Coba cek katalog di bagian Hilang.']);

        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'gemini-3.5-flash-lite')
            && $request->hasHeader('Accept', 'application/json')
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && ! str_contains($request->url(), 'test-key'));
    }

    public function test_grounding_includes_public_items_without_private_contact(): void
    {
        $owner = User::factory()->create([
            'email' => 'rahasia@example.com',
            'whatsapp' => '081234567890',
        ]);
        Item::factory()->found()->for($owner)->create([
            'title' => 'Dompet biru di Perpustakaan',
            'status' => 'in_verification',
            'specific_location' => 'Rak dekat tangga',
            'verification_question' => 'Apa isi saku luar?',
            'description' => 'Hubungi saya di nomor pribadi.',
        ]);
        Item::factory()->found()->create(['title' => 'Dompet tersembunyi', 'is_taken_down' => true]);
        Item::factory()->found()->resolved()->create(['title' => 'Dompet selesai']);
        Item::factory()->count(7)->found()->create(['title' => 'Kunci motor']);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Ada tiket dompet biru.']]]]],
            ]),
        ]);

        $this->postJson(route('assistant.chat'), ['message' => 'Ada dompet hilang?'])->assertOk();

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data());

            return str_contains($body, 'Dompet biru di Perpustakaan')
                && ! str_contains($body, 'Rak dekat tangga')
                && ! str_contains($body, 'Apa isi saku luar?')
                && ! str_contains($body, 'Hubungi saya')
                && ! str_contains($body, 'Dompet tersembunyi')
                && ! str_contains($body, 'Dompet selesai')
                && ! str_contains($body, 'Kunci motor')
                && ! str_contains($body, 'rahasia@example.com')
                && ! str_contains($body, '081234567890');
        });
    }

    public function test_contact_details_in_free_text_are_omitted_from_gemini_requests(): void
    {
        Item::factory()->found()->create(['title' => 'Dompet biru 0812-3456-7890']);
        Http::fake(fn () => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Cek di Temuan.']]]]],
        ]));

        $this->postJson(route('assistant.chat'), [
            'message' => 'Ada dompet? saya@example.org',
            'history' => [['role' => 'user', 'content' => 'Nomor saya +62 812 1234 5678']],
        ])->assertOk();

        Http::assertSent(function (Request $request): bool {
            $body = json_encode($request->data());

            return str_contains($body, 'Dompet biru')
                && ! str_contains($body, '0812-3456-7890')
                && ! str_contains($body, 'saya@example.org')
                && ! str_contains($body, '812 1234 5678');
        });
    }

    public function test_assistant_falls_back_without_api_key(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $response = $this->postJson(route('assistant.chat'), ['message' => 'Halo asisten']);

        $response->assertOk();
        $this->assertStringContainsString('Panduan', $response->json('reply'));
        Http::assertNothingSent();
    }

    public function test_assistant_answers_search_guidance_without_api_key(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        $response = $this->postJson(route('assistant.chat'), ['message' => 'Bagaimana mencari barang hilang?']);

        $response->assertOk();
        $this->assertStringContainsString('temuan', mb_strtolower($response->json('reply')));
        $this->assertStringContainsString('lokasi', mb_strtolower($response->json('reply')));
        Http::assertNothingSent();
    }

    public function test_assistant_falls_back_when_provider_fails(): void
    {
        config(['services.gemini.fallback_model' => 'gemini-3.5-flash-lite']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'boom'], 500),
        ]);

        $response = $this->postJson(route('assistant.chat'), ['message' => 'Halo asisten']);

        $response->assertOk();
        $this->assertStringContainsString('Panduan', $response->json('reply'));
        Http::assertSentCount(1);
    }

    public function test_assistant_uses_fallback_model_when_primary_is_unavailable(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(['error' => 'overloaded'], 503),
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Jawaban dari model cadangan.']]]]],
            ]),
        ]);

        $response = $this->postJson(route('assistant.chat'), ['message' => 'Apa yang perlu dilakukan?']);

        $response->assertOk()->assertJson(['reply' => 'Jawaban dari model cadangan.']);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'gemini-3.1-flash-lite')
            && $request->hasHeader('x-goog-api-key', 'test-key'));
    }

    public function test_connection_timeout_leaves_time_for_the_second_model(): void
    {
        $timeouts = [];
        Http::fake(function (Request $request, array $options) use (&$timeouts) {
            $timeouts[] = $options['timeout'];

            return str_contains($request->url(), 'gemini-3.5-flash-lite')
                ? Http::failedConnection('cURL error 28: Operation timed out')
                : Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Buka Temuan.']]]]]]);
        });

        $this->postJson(route('assistant.chat'), ['message' => 'Saya kehilangan kunci.'])
            ->assertOk()->assertJsonPath('reply', 'Buka Temuan.');

        $this->assertCount(2, $timeouts);
        $this->assertGreaterThan(0, min($timeouts));
        $this->assertLessThanOrEqual(10, array_sum($timeouts));
    }

    public function test_empty_or_incomplete_replies_use_the_backup_without_showing_internal_thoughts(): void
    {
        Http::fakeSequence()
            ->push(['candidates' => [['content' => ['parts' => []]]]])
            ->push(['candidates' => [['content' => ['parts' => [
                ['thought' => true, 'text' => 'Catatan internal'], ['text' => 'Buka '], ['text' => 'Temuan.'],
            ]]]]])
            ->push(['candidates' => [['finishReason' => 'MAX_TOKENS', 'content' => ['parts' => [['text' => 'Buka ']]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Buka Temuan.']]]]]]);

        foreach (['Dompet saya hilang.', 'Saya kehilangan kunci.'] as $question) {
            $this->postJson(route('assistant.chat'), ['message' => $question])
                ->assertOk()->assertJsonPath('reply', 'Buka Temuan.');
        }
    }

    public function test_invalid_key_stops_after_one_attempt_and_null_history_is_accepted(): void
    {
        Http::fake(fn () => Http::response([], 403));

        $response = $this->postJson(route('assistant.chat'), ['message' => 'Bagaimana cara mencari barang?', 'history' => null]);

        $this->assertStringContainsString('Cari barang', $response->assertOk()->json('reply'));
        Http::assertSentCount(1);
    }

    public function test_assistant_distinguishes_searching_from_reporting_and_explains_claim_evidence(): void
    {
        config(['services.gemini.api_key' => null]);
        Http::fake();

        foreach (['Bagaimana cara mencari barang temuan?', 'Di mana saya bisa mencari laporan dompet?', 'Ada headphone hitam di perpustakaan?'] as $question) {
            $reply = $this->postJson(route('assistant.chat'), ['message' => $question])->assertOk()->json('reply');
            $this->assertStringContainsString('Cari barang', $reply);
            $this->assertStringNotContainsString('Buat laporan', $reply);
        }

        $reply = $this->postJson(route('assistant.chat'), ['message' => 'Apakah foto bukti klaim wajib?'])->assertOk()->json('reply');
        $this->assertStringContainsString('opsional', mb_strtolower($reply));
        $this->assertStringContainsString('wajib unggah foto', $reply);
        $this->assertStringContainsString('15 karakter', $reply);
        $this->assertStringContainsString('4 MB', $reply);
        Http::assertNothingSent();
    }

    public function test_offline_search_matches_the_requested_place_and_only_active_public_reports(): void
    {
        $location = Location::factory()->create(['name' => 'Lapangan Basket']);
        Item::factory()->found()->for($location)->create(['title' => 'Kacamata hitam berbingkai bulat', 'status' => 'in_verification']);
        Item::factory()->found()->for($location)->create(['title' => 'Kacamata merah', 'is_taken_down' => true]);
        Item::factory()->found()->for($location)->resolved()->create(['title' => 'Kacamata biru']);
        Item::factory()->lost()->create(['title' => 'Kacamata hijau']);
        Item::factory()->lost()->for($location)->create(['title' => 'Ransel biru tertinggal']);
        Http::fake(fn () => Http::response([], 429));

        $reply = $this->postJson(route('assistant.chat'), ['message' => 'Ada kacamata di lapangan basket?'])->assertOk()->json('reply');

        $this->assertStringContainsString('Kacamata hitam berbingkai bulat', $reply);
        $this->assertStringContainsString('Lapangan Basket', $reply);
        $this->assertStringNotContainsString('merah', $reply);
        $this->assertStringNotContainsString('biru', $reply);
        $this->assertStringNotContainsString('hijau', $reply);
        Http::assertSentCount(2);

        $lostReply = $this->postJson(route('assistant.chat'), ['message' => 'Ada yang kehilangan ransel di lapangan basket?'])->assertOk()->json('reply');

        $this->assertStringContainsString('kehilangan', mb_strtolower($lostReply));
        $this->assertStringContainsString('Ransel biru tertinggal', $lostReply);
        $this->assertStringContainsString('Lapangan Basket', $lostReply);
        Http::assertSentCount(4);
    }

    public function test_assistant_answers_common_questions_when_provider_is_unavailable(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'overloaded'], 503),
        ]);

        $questions = [
            ['Bagaimana mencari barang hilang?', 'temuan'],
            ['Bagaimana melaporkan barang hilang?', 'kehilangan'],
            ['Saya menemukan barang. Apa yang harus saya tulis?', 'pertanyaan untuk pemilik'],
            ['Bagaimana cara mengajukan klaim?', 'pertanyaan penemu'],
            ['Apakah nomor WhatsApp dibagikan?', 'setelah pengajuan disetujui'],
            ['Bagaimana memeriksa pengajuan masuk?', 'periksa jawaban'],
        ];

        foreach ($questions as [$message, $expected]) {
            $response = $this->postJson(route('assistant.chat'), ['message' => $message]);

            $response->assertOk();
            $this->assertStringContainsString($expected, mb_strtolower($response->json('reply')));
        }
    }

    public function test_assistant_validates_message(): void
    {
        Http::fake();

        $this->postJson(route('assistant.chat'), ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        $this->postJson(route('assistant.chat'), ['message' => str_repeat('a', 501)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('message');

        Http::assertNothingSent();
    }

    public function test_assistant_limits_history_sent_to_gemini(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Baik.']]]]],
            ]),
        ]);

        $history = [];

        for ($i = 0; $i < 8; $i++) {
            $history[] = ['role' => $i % 2 === 0 ? 'user' : 'assistant', 'content' => 'giliran '.$i];
        }

        $this->postJson(route('assistant.chat'), [
            'message' => 'Pertanyaan terakhir',
            'history' => $history,
        ])->assertOk();

        Http::assertSent(function (Request $request): bool {
            $contents = $request->data()['contents'] ?? [];

            return count($contents) === 9
                && str_contains(json_encode($contents), 'Pertanyaan terakhir');
        });

        $this->postJson(route('assistant.chat'), [
            'message' => 'Terlalu banyak',
            'history' => array_merge($history, [['role' => 'user', 'content' => 'giliran 8']]),
        ])->assertStatus(422)->assertJsonValidationErrors('history');
    }

    public function test_assistant_is_rate_limited(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Baik.']]]]],
            ]),
        ]);

        for ($i = 0; $i < 15; $i++) {
            $this->postJson(route('assistant.chat'), ['message' => 'Pesan '.$i])->assertOk();
        }

        $this->postJson(route('assistant.chat'), ['message' => 'Pesan ke-16'])
            ->assertStatus(429);
    }
}
