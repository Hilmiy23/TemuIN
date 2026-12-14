<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'min:15', 'max:2000'],
            'proof_photo' => [$this->route('item')->isLost() ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'answer' => 'jawaban Anda',
            'proof_photo' => 'foto bukti',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answer.min' => 'Jelaskan ciri barang dalam sedikitnya 15 karakter.',
            'proof_photo.required' => 'Unggah foto barang yang Anda temukan.',
            'proof_photo.dimensions' => 'Lebar dan tinggi foto masing-masing maksimal 6.000 piksel.',
            'proof_photo.max' => 'Ukuran foto bukti maksimal 4 MB.',
        ];
    }
}
