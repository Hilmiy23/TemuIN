<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWhatsAppRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->whatsapp)) {
            $this->merge(['whatsapp' => preg_replace('/^\+?62/', '0', $this->whatsapp)]);
        }
    }

    public function rules(): array
    {
        return [
            'whatsapp' => ['bail', 'required', 'string', 'regex:/^08[0-9]{7,12}$/', Rule::unique('users')->ignore($this->user())],
        ];
    }

    public function messages(): array
    {
        return [
            'whatsapp.required' => 'Masukkan nomor WhatsApp Anda.',
            'whatsapp.regex' => 'Gunakan awalan 08, 628, atau +628, lalu 7–12 angka tanpa spasi.',
            'whatsapp.unique' => 'Nomor WhatsApp ini sudah dipakai akun lain.',
        ];
    }
}
