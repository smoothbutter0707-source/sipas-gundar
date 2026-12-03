<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterMahasiswaRequest extends FormRequest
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
        $maxYear = (int) date('Y') + 1;

        return [
            'nama' => ['required', 'string', 'max:50'],
            'npm' => ['required', 'string', 'max:15', 'unique:sipas_mahasiswa,sipas_mahasiswa_npm'],
            'angkatan' => ['required', 'integer', 'min:2000', "max:{$maxYear}"],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:sipas_users,sipas_user_email'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 50 karakter.',
            'npm.required' => 'NPM wajib diisi.',
            'npm.max' => 'NPM maksimal 15 karakter.',
            'npm.unique' => 'NPM sudah terdaftar dalam sistem.',
            'angkatan.required' => 'Angkatan wajib dipilih.',
            'angkatan.integer' => 'Angkatan harus berupa tahun yang valid.',
            'angkatan.min' => 'Tahun angkatan tidak valid.',
            'angkatan.max' => 'Tahun angkatan tidak valid.',
            'email.required' => 'Email pribadi wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 100 karakter.',
            'email.unique' => 'Email sudah terdaftar. Silakan gunakan email lain atau login.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}
