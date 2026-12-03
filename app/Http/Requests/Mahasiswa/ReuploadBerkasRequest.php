<?php

namespace App\Http\Requests\Mahasiswa;

use Illuminate\Foundation\Http\FormRequest;

class ReuploadBerkasRequest extends FormRequest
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
            'berkas' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'berkas.required' => 'Pilih file PDF perbaikan terlebih dahulu.',
            'berkas.file' => 'Berkas yang diunggah tidak valid.',
            'berkas.mimes' => 'Format berkas wajib PDF.',
            'berkas.mimetypes' => 'Format berkas wajib PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
