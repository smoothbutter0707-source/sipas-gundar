<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLandingPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label_prodi' => ['required', 'string', 'max:255'],
            'hero_judul' => ['required', 'string', 'max:255'],
            'hero_deskripsi' => ['required', 'string', 'max:1000'],
            'hero_cta' => ['required', 'string', 'max:100'],
            'search_placeholder' => ['required', 'string', 'max:255'],
            'footer_kiri' => ['required', 'string', 'max:255'],
            'footer_kanan' => ['required', 'string', 'max:255'],
            'pesan_periode_ditutup' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label_prodi.required' => 'Label program studi wajib diisi.',
            'hero_judul.required' => 'Judul utama wajib diisi.',
            'hero_deskripsi.required' => 'Deskripsi utama wajib diisi.',
            'hero_cta.required' => 'Teks tombol utama wajib diisi.',
            'search_placeholder.required' => 'Placeholder pencarian wajib diisi.',
            'footer_kiri.required' => 'Teks footer kiri wajib diisi.',
            'footer_kanan.required' => 'Teks footer kanan wajib diisi.',
        ];
    }
}
