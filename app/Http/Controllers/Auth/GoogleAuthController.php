<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->with('status', 'Masuk dengan Google belum diaktifkan.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')->with('status', 'Masuk dengan Google belum diaktifkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $exception) {
            return redirect()->route('login')->withErrors([
                'email' => 'Sesi masuk Google kedaluwarsa. Silakan coba lagi.',
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('login')->withErrors([
                'email' => 'Gagal masuk dengan Google. Coba lagi.',
            ]);
        }

        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $claims = $googleUser->getRaw();

        if (blank($googleUser->getId()) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($claims['email_verified'] ?? false) !== true) {
            return redirect()->route('login')->withErrors([
                'email' => 'Pilih akun Google dengan alamat email terverifikasi.',
            ]);
        }

        $user = User::query()->where('google_id', $googleUser->getId())->first();

        if ($user && Str::lower($user->email) !== $email) {
            return redirect()->route('login')->withErrors(['email' => 'Email akun Google berubah. Hubungi admin TemuIN.']);
        }

        if (! $user) {
            $existing = User::query()->where('email', $email)->first();

            if ($existing) {
                if (blank($existing->email_verified_at) || filled($existing->google_id) || $existing->canUsePassword()) {
                    return redirect()->route('login')->withErrors([
                        'email' => 'Email ini sudah terdaftar dan belum bisa dihubungkan. Hubungi admin TemuIN.',
                    ]);
                }

                $existing->forceFill(['google_id' => $googleUser->getId()])->save();
                $user = $existing;
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: Str::before($email, '@'),
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'password' => Hash::make(Str::random(40)),
                    'avatar_path' => $googleUser->getAvatar(),
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        if (filled($googleUser->getAvatar()) && blank($user->avatar_path)) {
            $user->forceFill(['avatar_path' => $googleUser->getAvatar()])->save();
        }

        Auth::login($user);
        request()->session()->regenerate();
        request()->session()->put('google_login_at', now()->timestamp);
        request()->session()->forget('report_prompt');

        return blank($user->whatsapp) ? redirect()->route('profile.edit') : redirect()->intended(route('dashboard'));
    }

    private function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'))
            && filled(config('services.google.redirect'));
    }
}
