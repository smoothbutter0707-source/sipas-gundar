<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBerkasStatusRequest extends FormRequest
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
            'hasil' => ['required', 'in:Belum Diperiksa,Lengkap,Tidak Lengkap,belum_diperiksa,lengkap,tidak_lengkap'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hasil.required' => 'Status hasil pemeriksaan berkas wajib dipilih.',
            'hasil.in' => 'Status hasil pemeriksaan berkas tidak valid.',
            'catatan.max' => 'Catatan berkas maksimal 1000 karakter.',
        ];
    }
}
