<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthDestinationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_to_the_report_even_when_the_finder_has_closed_it(): void
    {
        $item = Item::factory()->found()->create();
        $this->get(route('login', ['item' => $item, 'action' => 'klaim']))->assertSee($item->title);
        $user = User::factory()->create(['role' => 'demo', 'password' => 'baru12345']);
        $this->get('/daftar')->assertRedirect(route('login'));
        $item->update(['status' => 'closed']);
        $this->post(route('login.store'), [
            'email' => $user->email, 'password' => 'baru12345',
        ])->assertRedirect(route('items.show', $item).'#klaim');
        $this->get(route('items.show', $item))->assertSee('Laporan ditutup')->assertDontSee('Kirim klaim');
    }

    public function test_comment_link_preserves_the_target_across_login(): void
    {
        $item = Item::factory()->lost()->create();
        $user = User::factory()->admin()->create(['password' => 'baru12345']);
        $search = ['q' => 'kunci', 'type' => 'lost', 'page' => 2];
        $login = route('login', ['item' => $item, 'action' => 'komentar'] + $search);
        $detail = route('items.show', [$item] + $search);
        $this->get($detail)->assertSee($login);
        $this->get($login.'&extra=ignored')->assertSee($item->title);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'baru12345'])
            ->assertRedirect($detail.'#komentar');
        $this->get($detail)->assertSee(route('home', $search));
    }

    public function test_manual_registration_is_closed_on_both_interfaces(): void
    {
        $data = ['name' => 'Rani', 'email' => 'rani@mhs.unesa.ac.id', 'whatsapp' => '081234567890',
            'password' => 'baru12345', 'password_confirmation' => 'baru12345'];
        $this->post('/daftar', $data)->assertStatus(405);
        $this->postJson('/api/v1/auth/register', $data)->assertNotFound();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_login_is_limited_to_explicit_demo_and_admin_roles(): void
    {
        foreach (['user', 'demo', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'password' => 'baru12345']);
            $data = ['email' => $user->email, 'password' => 'baru12345'];
            if ($role === 'user') {
                $this->post(route('login.store'), $data)->assertSessionHasErrors('email');
                $this->assertGuest();
                $this->postJson('/api/v1/auth/login', $data)->assertUnprocessable();
                $this->assertDatabaseCount('personal_access_tokens', 0);
            } else {
                $this->postJson('/api/v1/auth/login', $data)->assertOk()->assertJsonStructure(['token']);
            }
        }
    }
}
