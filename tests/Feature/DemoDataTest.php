<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\ItemReport;
use App\Models\User;
use App\Notifications\HandoverEnded;
use Database\Seeders\SampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_campus_setup_is_repeatable_and_separate_from_demo_accounts(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('locations', 20);
        $this->assertDatabaseCount('categories', 6);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('items', 0);
    }

    #[TestWith(['local'])]
    #[TestWith(['production'])]
    public function test_all_six_accounts_can_log_in_after_non_interactive_seeding(string $environment): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->app->detectEnvironment(fn () => $environment);
        try {
            $this->artisan('db:seed', [
                '--class' => SampleSeeder::class,
                '--force' => true,
                '--no-interaction' => true,
            ])->assertSuccessful();
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }

        $users = User::all();
        $this->assertCount(6, $users);
        $this->assertCount(1, $users->where('role', 'admin'));
        foreach ($users as $user) {
            $credentials = ['email' => $user->email, 'password' => 'password1234'];
            $this->assertNotSame($credentials['password'], $user->getRawOriginal('password'));
            $this->postJson(route('api.auth.login'), $credentials)->assertOk()->assertJsonPath('user.id', $user->id);
            $this->post(route('login.store'), $credentials)->assertSessionHasNoErrors();
            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }
    }

    private function seedDemo(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(SampleSeeder::class);
    }

    public function test_the_demo_includes_photos_and_claims_for_comparison(): void
    {
        $this->seedDemo();
        $photos = Item::whereNotNull('photo_path')->get();
        $this->assertDatabaseCount('locations', 20);
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseHas('users', ['name' => 'KaKa', 'email' => 'kaka@temuin.test', 'role' => 'demo']);
        $this->assertDatabaseCount('items', 20);
        $this->assertCount(20, $photos->pluck('photo_path')->unique());
        $this->assertDatabaseCount('claims', 15);
        $this->assertDatabaseCount('comments', 15);
        $this->assertDatabaseCount('item_reports', 4);
        $this->assertSame(2, ItemReport::where('status', 'pending')->count());
        foreach (['lost', 'found'] as $type) {
            $this->assertCount(10, $photos->where('type', $type));
            $this->assertSame(7, Item::visible()->where('type', $type)->whereIn('status', ['open', 'in_verification'])->count());
        }
        $this->assertSame(['awaiting_handover' => 2, 'closed' => 1, 'in_verification' => 4, 'open' => 10, 'resolved' => 3],
            $photos->countBy('status')->sortKeys()->all());
        $this->assertSame(['approved' => 5, 'cancelled' => 2, 'pending' => 5, 'rejected' => 3], Claim::all()->countBy('status')->sortKeys()->all());
        foreach ($photos as $item) {
            $this->assertNotEmpty($item->verification_question);
            $this->assertTrue($item->hasPhoto());
            $this->assertNotFalse(getimagesize(Storage::disk('public')->path($item->photo_path)));
        }
        $this->assertSame(2, $photos->sole('title', 'Headphone hitam di ruang baca')->pendingClaims()->count());
        $this->assertFalse($photos->sole('photo_path', 'items/demo-iphone.webp')->claims()->exists());
        $card = $photos->sole('photo_path', 'items/demo-kartu-mahasiswa.webp');
        $this->get(route('items.show', $card))->assertOk()
            ->assertSee($card->photoUrl())->assertDontSee('Foto ilustrasi oleh');
        $this->getJson('/api/v1/items/'.$card->id)->assertOk()
            ->assertJsonPath('data.photo_url', $card->photoUrl())->assertJsonMissingPath('data.photo_credit');

        $this->expectExceptionMessage('Data demo hanya untuk database tanpa akun dan laporan');
        $this->seed(SampleSeeder::class);
    }

    public function test_discovery_photos_are_distinct_and_only_served_to_authorized_viewers(): void
    {
        $this->seedDemo();
        $proofs = Claim::whereHas('item', fn ($items) => $items->where('type', 'lost'))->get();
        $this->assertCount(7, $proofs);
        $hashes = [];
        foreach ($proofs as $claim) {
            $path = $claim->proof_photo_path;
            $this->assertStringStartsWith('claims/', $path);
            Storage::disk('public')->assertMissing($path);
            $file = Storage::disk('local')->path($path);
            $this->assertSame('image/webp', getimagesize($file)['mime']);
            $hashes[] = hash_file('sha256', $file);
            $this->assertNotSame(hash_file('sha256', Storage::disk('public')->path($claim->item->photo_path)), end($hashes));
        }
        $this->assertCount(7, array_unique($hashes));
        $claim = $proofs->sole('status', 'rejected');
        $this->actingAs($claim->item->user)->get($claim->proofPhotoUrl())->assertOk();
        $this->actingAs($claim->item->approvedClaim->claimant)->get($claim->proofPhotoUrl())->assertForbidden();
    }

    public function test_both_demo_handovers_can_be_played_without_contacting_real_numbers(): void
    {
        $this->seedDemo();
        $users = User::all()->keyBy('name');
        $this->assertCount(6, $users->pluck('whatsapp')->unique());
        foreach ($users as $user) {
            $this->assertMatchesRegularExpression('/^0800[0-9]{8}$/', $user->whatsapp);
            $this->assertNull($user->whatsappLink());
        }
        $kaka = $users['KaKa'];
        $ersan = $users['Ersan'];
        $handovers = Item::where('status', 'awaiting_handover')->get();
        foreach (['lost', 'found'] as $type) {
            $item = $handovers->sole('type', $type);
            $claim = $item->approvedClaim;
            $this->assertTrue($kaka->can('confirm', $claim));
            $this->assertFalse($ersan->can('confirm', $claim));
            $this->assertNull($claim->contactFor($users['Tedskuy']));
            $this->actingAs($kaka)->get(route('items.show', $item))->assertSee($ersan->whatsapp)->assertSee('Nomor simulasi')->assertDontSee('wa.me/');
            if ($type === 'lost') {
                $this->patch(route('claims.confirm', $claim))->assertSessionHasNoErrors();
                $this->assertSame('resolved', $item->refresh()->status);
            } else {
                $this->actingAs($ersan)->patch(route('claims.cancel', $claim), ['reason' => 'Ternyata barangnya berbeda.'])->assertSessionHasNoErrors();
                $this->assertSame('open', $item->refresh()->status);
            }
            $this->assertNull($claim->refresh()->contactFor($kaka));
        }
        $ersan->whatsapp = '081234567890';
        $this->assertSame('https://wa.me/6281234567890', $ersan->whatsappLink());
    }

    public function test_demo_activity_and_notifications_follow_the_handover_timeline(): void
    {
        $this->seedDemo();
        $events = DatabaseNotification::where('type', HandoverEnded::class)->get()->keyBy('data.claim_id');
        $this->assertCount(5, $events);
        $this->assertTrue(DatabaseNotification::whereNull('read_at')->exists());
        $this->assertTrue(DatabaseNotification::whereNotNull('read_at')->exists());
        foreach (Claim::with('item')->get() as $claim) {
            $this->assertTrue($claim->created_at->gt($claim->item->created_at));
            if ($claim->isPending()) {
                $this->assertSame('in_verification', $claim->item->status);

                continue;
            }
            $this->assertTrue($claim->decided_at->gt($claim->created_at));
            if ($claim->status === 'cancelled') {
                $this->assertNotEmpty($claim->cancellation_reason);
                $this->assertSame('open', $claim->item->status);
            }
            $end = $claim->cancelled_at ?? $claim->item->resolved_at;
            if ($end) {
                $this->assertTrue($end->gt($claim->decided_at) && $end->isPast());
                $this->assertTrue($end->equalTo($events[$claim->id]->created_at));
            }
        }
    }
}
