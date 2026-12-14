<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Claim;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->only(['name', 'whatsapp']);

        if ($request->boolean('remove_avatar') && filled($user->avatar_path)) {
            $this->deleteLocalAvatar($user->avatar_path);
            $data['avatar_path'] = null;
        }

        if ($request->hasFile('avatar')) {
            $this->deleteLocalAvatar($user->avatar_path);

            $data['avatar_path'] = $request->file('avatar')->store('avatars', config('filesystems.media_disk'));
        }

        if ($request->filled('password')) {
            $data['password'] = $request->validated('password');
        }

        $completing = blank($user->whatsapp);
        $user->update($data);

        return ($completing ? redirect()->intended(route('dashboard')) : back())->with('status', 'Profil tersimpan.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->google_id && ! $user->canUsePassword()) {
            if ($request->session()->get('google_login_at', 0) < now()->subMinutes(10)->timestamp) {
                return back()->withErrors(['confirm_email' => 'Keluar, lalu masuk lagi dengan Google sebelum menghapus akun.'], 'userDeletion');
            }

            $request->validateWithBag('userDeletion', [
                'confirm_email' => ['required', 'string', Rule::in([$user->email])],
            ], ['confirm_email.in' => 'Alamat email tidak cocok.']);
        } else {
            $request->validateWithBag('userDeletion', [
                'password' => ['required', 'current_password'],
            ], [
                'password.required' => 'Masukkan kata sandi untuk menghapus akun.',
                'password.current_password' => 'Kata sandi Anda tidak cocok.',
            ]);
        }

        if ($user->items()->where('status', 'awaiting_handover')->exists()
            || $user->claims()->where('status', 'approved')->whereHas('item', fn ($query) => $query->where('status', 'awaiting_handover'))->exists()) {
            return back()->withErrors(['handover' => 'Selesaikan atau batalkan serah terima sebelum menghapus akun.'], 'userDeletion');
        }

        // The database cascades these deletions without firing Eloquent events.
        $photos = $user->items()->whereNotNull('photo_path')->pluck('photo_path')->all();
        $proofs = Claim::whereNotNull('proof_photo_path')
            ->where(fn ($query) => $query->where('claimant_id', $user->id)
                ->orWhereIn('item_id', $user->items()->select('id')))
            ->pluck('proof_photo_path')->all();

        Auth::logout();
        $user->delete();
        $this->deleteLocalAvatar($user->avatar_path);
        Storage::disk(config('filesystems.media_disk'))->delete($photos);
        Storage::disk('local')->delete($proofs);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Akun Anda sudah dihapus.');
    }

    private function deleteLocalAvatar(?string $path): void
    {
        if (filled($path) && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk(config('filesystems.media_disk'))->delete($path);
        }
    }
}
