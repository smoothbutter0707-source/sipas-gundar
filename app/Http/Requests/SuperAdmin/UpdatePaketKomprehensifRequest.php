<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePaketKomprehensifRequest extends FormRequest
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
            'pakets' => ['required', 'array', 'size:3'],
            'pakets.*.materi' => ['required', 'array', 'size:3'],
            'pakets.*.materi.*' => ['required', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pakets.required' => 'Data paket Komprehensif wajib dikirim.',
            'pakets.size' => 'Jumlah paket Komprehensif harus tepat 3 paket.',
            'pakets.*.materi.required' => 'Daftar materi setiap paket wajib diisi.',
            'pakets.*.materi.size' => 'Setiap paket Komprehensif wajib berisi tepat 3 materi.',
            'pakets.*.materi.*.required' => 'Nama mata kuliah materi tidak boleh kosong.',
            'pakets.*.materi.*.max' => 'Nama mata kuliah materi maksimal 150 karakter.',
        ];
    }
}
