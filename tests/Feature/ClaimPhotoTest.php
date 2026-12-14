<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClaimPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_proof_is_private_and_requires_access_to_the_claim_and_report(): void
    {
        $public = Storage::fake('public');
        $private = Storage::fake('local');
        $item = Item::factory()->found()->create();
        $user = User::factory()->create();
        $photo = UploadedFile::fake()->image('bukti.jpg');

        $this->actingAs($user)->post(route('claims.store', $item), [
            'answer' => 'Resleting saku dalamnya berwarna biru.',
            'proof_photo' => $photo,
        ])->assertSessionHasNoErrors();

        $claim = $item->claims()->sole();
        $public->assertMissing($claim->proof_photo_path);
        $private->assertExists($claim->proof_photo_path);
        $url = $claim->proofPhotoUrl();
        $this->get($url)->assertOk()->assertStreamedContent($photo->getContent());
        $this->actingAs($item->user)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $item->update(['is_taken_down' => true]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get($url)->assertOk();
        $private->delete($claim->proof_photo_path);
        $this->get($url)->assertNotFound();
    }

    public function test_api_returns_a_photo_link_that_accepts_the_claimants_token(): void
    {
        $private = Storage::fake('local');
        $claim = Claim::factory()->create(['proof_photo_path' => 'claims/bukti.png']);
        $private->put($claim->proof_photo_path, 'bukti');
        $token = $claim->claimant->createToken('ponsel')->plainTextToken;

        $this->getJson($claim->proofPhotoUrl())->assertUnauthorized();
        $url = $this->withToken($token)->getJson('/api/v1/claims')->assertOk()->json('data.0.proof_photo_url');
        $this->withToken($token)->get($url)->assertOk()->assertStreamedContent('bukti');
    }

    public function test_deleting_an_account_cleans_up_proofs_on_both_sides_of_a_claim(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create(['password' => 'contoh1234']);
        $item = Item::factory()->found()->for($user)->create();
        Claim::factory()->for($item)->create(['proof_photo_path' => 'claims/masuk.jpg']);
        Claim::factory()->for($user, 'claimant')->create(['proof_photo_path' => 'claims/keluar.jpg']);
        Claim::factory()->create(['proof_photo_path' => 'claims/lain.jpg']);
        foreach (['masuk', 'keluar', 'lain'] as $name) {
            $disk->put("claims/$name.jpg", 'bukti');
        }

        $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'contoh1234'])->assertSessionHasNoErrors();
        $disk->assertMissing(['claims/masuk.jpg', 'claims/keluar.jpg']);
        $disk->assertExists('claims/lain.jpg');
    }
}
