<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifikasiRegistrasiRequest extends FormRequest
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
            'tindakan' => ['required', 'in:setujui,tolak'],
            'catatan_otomatis' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tindakan.required' => 'Pilih tindakan verifikasi (Setujui atau Tolak).',
            'tindakan.in' => 'Tindakan verifikasi tidak valid.',
            'catatan_otomatis.max' => 'Catatan pencocokan SIA maksimal 1000 karakter.',
        ];
    }
}
