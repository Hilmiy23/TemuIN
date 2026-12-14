<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    public function test_google_redirect_sends_user_to_provider(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('redirect')->once()->andReturn(redirect('https://accounts.google.com/o/oauth2/auth'));

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect('https://accounts.google.com/o/oauth2/auth');
    }

    public function test_google_callback_registers_new_user(): void
    {
        $this->mockGoogleUser('google-123', 'budi@gmail.com', 'Budi Santoso', 'https://example.com/budi.png', ['email_verified' => true]);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('profile.edit'));

        $user = User::query()->where('email', 'budi@gmail.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);
    }

    public function test_institutional_login_preserves_the_intended_report_form_and_requires_fresh_login_for_deletion(): void
    {
        $this->get(route('items.create'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('Masuk dengan Google')->assertDontSee('Google UNESA')->assertDontSee('akun demo');
        $email = 'akun@mhs.unesa.ac.id';
        $this->mockGoogleUser('google-campus', $email, 'Akun', null, ['hd' => 'mhs.unesa.ac.id', 'email_verified' => true]);
        $this->get(route('auth.google.callback'))->assertRedirect(route('profile.edit'));
        $this->get(route('profile.edit'))->assertOk()->assertDontSee('Ganti kata sandi');
        $this->patch(route('profile.update'), ['email' => $email, 'name' => 'Akun', 'whatsapp' => '+6281234567890'])
            ->assertRedirect(route('items.create'));
        $this->assertDatabaseHas('users', ['email' => $email, 'whatsapp' => '081234567890']);
        $this->travel(11)->minutes();
        $this->delete(route('profile.destroy'), ['confirm_email' => $email])->assertSessionHasErrorsIn('userDeletion', 'confirm_email');
        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'user']);
    }

    public function test_google_callback_logs_in_existing_linked_user(): void
    {
        $user = User::factory()->create([
            'email' => 'sari@unesa.ac.id',
            'google_id' => 'google-999',
        ]);

        $this->mockGoogleUser('google-999', 'sari@unesa.ac.id', 'Sari', null);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::query()->count());
    }

    public function test_google_callback_links_verified_existing_email(): void
    {
        $user = User::factory()->create([
            'email' => 'dewi@unesa.ac.id',
            'google_id' => null,
        ]);

        $this->mockGoogleUser('google-777', 'dewi@unesa.ac.id', 'Dewi', null);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('dashboard'));

        $this->assertSame('google-777', $user->fresh()->google_id);
        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::query()->count());
    }

    public function test_google_callback_does_not_link_unverified_existing_email(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'baru@mhs.unesa.ac.id',
            'google_id' => null,
        ]);

        $this->mockGoogleUser('google-555', 'baru@mhs.unesa.ac.id', 'Baru', null);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertNull($user->fresh()->google_id);
        $this->assertGuest();
    }

    public function test_google_callback_handles_provider_error_gracefully(): void
    {
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andThrow(new InvalidStateException);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_google_routes_fall_back_when_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
            'services.google.redirect' => null,
        ]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'));

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_google_user_cannot_replace_their_verified_email_or_set_a_password(): void
    {
        $user = User::factory()->create([
            'google_id' => 'google-321',
            'password' => bcrypt('random-unknown'),
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'lain@unesa.ac.id',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertFalse(password_verify('rahasia123', $user->fresh()->password));
    }

    public function test_linked_account_cannot_change_email_on_login(): void
    {
        User::factory()->create(['google_id' => 'legacy']);
        $this->mockGoogleUser('legacy', 'lama@gmail.com', 'Lama', null);
        $this->get(route('auth.google.callback'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_google_account_deletion_requires_recent_google_login_and_email_confirmation(): void
    {
        $email = 'hapus@mhs.unesa.ac.id';
        $this->mockGoogleUser('google-delete', $email, 'Akun', null);
        $this->get(route('auth.google.callback'))->assertRedirect(route('profile.edit'));
        $this->delete(route('profile.destroy'), ['confirm_email' => 'salah@unesa.ac.id'])
            ->assertSessionHasErrorsIn('userDeletion', 'confirm_email');
        $this->assertDatabaseHas('users', ['email' => $email]);
        $this->delete(route('profile.destroy'), ['confirm_email' => $email])->assertRedirect(route('home'));
        $this->assertDatabaseMissing('users', ['email' => $email]);
    }

    #[DataProvider('invalidGoogleAccounts')]
    public function test_google_requires_verified_email(string $email, array $claims): void
    {
        $this->mockGoogleUser('outside', $email, 'Akun', null, $claims);
        $this->get(route('auth.google.callback'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public static function invalidGoogleAccounts(): array
    {
        return [
            ['nama@', ['email_verified' => true]],
            ['nama@unesa.ac.id', ['hd' => 'unesa.ac.id', 'email_verified' => false]],
            ['nama@mhs.unesa.ac.id', []],
            ['nama@gmail.com', ['email_verified' => 'false']],
        ];
    }

    public function test_a_different_google_identity_cannot_replace_a_linked_account(): void
    {
        $user = User::factory()->create(['google_id' => 'original', 'email' => 'akun@unesa.ac.id']);
        $this->mockGoogleUser('other', $user->email, 'Akun', null);
        $this->get(route('auth.google.callback'))->assertSessionHasErrors('email');
        $this->assertSame('original', $user->fresh()->google_id);
        $this->assertGuest();
    }

    private function mockGoogleUser(string $id, string $email, string $name, ?string $avatar, ?array $claims = null): void
    {
        $googleUser = (new SocialiteUser)
            ->setRaw($claims ?? ['email_verified' => true, 'hd' => 'unesa.ac.id'])
            ->map([
                'id' => $id,
                'name' => $name,
                'email' => $email,
                'avatar' => $avatar,
            ]);

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
}
