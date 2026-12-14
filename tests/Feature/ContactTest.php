<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_account_must_complete_profile_and_cannot_clear_or_duplicate_contact(): void
    {
        $user = User::factory()->admin()->create(['whatsapp' => null]);
        User::factory()->create(['whatsapp' => '081222223333']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('profile.edit'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('profile.edit'));
        $this->post(route('items.store'))->assertRedirect(route('profile.edit'));
        $profile = $user->only(['name', 'email']);
        foreach (['+6281222223333', '6281222223333', '081222223333', 'nomor'] as $number) {
            $this->patch(route('profile.update'), $profile + ['whatsapp' => $number])->assertSessionHasErrors('whatsapp');
        }
        $this->patch(route('profile.update'), $profile + ['whatsapp' => '6281122233344'])->assertSessionHasNoErrors();
        $this->get(route('admin.dashboard'))->assertOk();
        $this->patch(route('profile.update'), $profile)->assertSessionHasErrors('whatsapp');
        $this->assertSame('081122233344', $user->fresh()->whatsapp);
    }

    public function test_api_requires_contact_and_allows_completing_it(): void
    {
        $user = User::factory()->create(['whatsapp' => null]);
        Sanctum::actingAs($user);
        $this->getJson('/api/v1/claims')->assertJsonValidationErrors('whatsapp');
        $this->patchJson('/api/v1/auth/me', ['whatsapp' => '+6281299992222'])->assertOk()->assertJsonPath('data.whatsapp', '081299992222');
        $this->getJson('/api/v1/claims')->assertOk();
    }
}
