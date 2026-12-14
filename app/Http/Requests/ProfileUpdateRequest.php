<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileUpdateRequest extends UpdateWhatsAppRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $manual = $this->user()->canUsePassword();

        return parent::rules() + [
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'string', Rule::in([$this->user()->email])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'remove_avatar' => ['nullable', 'boolean'],
            'current_password' => $manual && $this->filled('password') ? ['required', 'current_password'] : ['nullable'],
            'password' => $manual ? ['nullable', 'confirmed', Password::min(8)->letters()->numbers()] : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'whatsapp' => 'nomor WhatsApp',
            'avatar' => 'foto profil',
            'current_password' => 'kata sandi saat ini',
            'password' => 'kata sandi baru',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
            'email.in' => 'Alamat email akun tidak dapat diubah di profil.',
            'password.prohibited' => 'Gunakan akun Google Anda untuk masuk.',
            'avatar.max' => 'Pilih foto profil berukuran maksimal 2 MB.',
            'avatar.dimensions' => 'Lebar dan tinggi foto profil masing-masing maksimal 4.000 piksel.',
            'current_password.current_password' => 'Kata sandi saat ini tidak cocok.',
        ];
    }
}
