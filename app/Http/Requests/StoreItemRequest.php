<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreItemRequest extends FormRequest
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
            'type' => ['required', Rule::in(['lost', 'found'])],
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'specific_location' => ['required', 'string', 'max:120'],
            'incident_date' => ['required', 'date', 'before_or_equal:today'],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
            'verification_question' => ['required', 'string', 'min:10', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis laporan',
            'title' => 'nama dan ciri barang',
            'category_id' => 'kategori',
            'location_id' => 'lokasi',
            'specific_location' => 'detail lokasi',
            'incident_date' => 'tanggal kejadian',
            'description' => 'keterangan',
            'photo' => 'foto barang',
            'verification_question' => 'pertanyaan verifikasi',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'incident_date.before_or_equal' => 'Tanggal kejadian tidak boleh melewati hari ini.',
            'type.required' => 'Pilih apakah Anda kehilangan atau menemukan barang.',
            'description.min' => 'Tulis sedikitnya 20 karakter tentang barang dan lokasi kejadian.',
            'verification_question.required' => 'Tulis pertanyaan tentang ciri khusus barang.',
            'verification_question.min' => 'Tulis pertanyaan sepanjang 10 karakter atau lebih.',
            'photo.dimensions' => 'Lebar dan tinggi foto masing-masing maksimal 6.000 piksel.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ];
    }
}
