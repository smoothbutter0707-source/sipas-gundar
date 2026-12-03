<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdminRequest extends FormRequest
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
            'nama' => ['required', 'string', 'max:50'],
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
            'nama.required' => 'Nama tampilan admin wajib diisi.',
            'nama.max' => 'Nama tampilan maksimal 50 karakter.',
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email admin tidak valid.',
            'email.max' => 'Email admin maksimal 100 karakter.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'password.required' => 'Password awal admin wajib diisi.',
            'password.min' => 'Password awal minimal 8 karakter.',
        ];
    }
}
