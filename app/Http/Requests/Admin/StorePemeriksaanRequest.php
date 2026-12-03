<?php

namespace App\Http\Requests\Admin;

use App\Models\Catatan;
use App\Services\PemeriksaanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePemeriksaanRequest extends FormRequest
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
            'kategori_hasil' => ['required'],
            'catatan_pemeriksaan' => ['nullable', 'string', 'max:2000'],
            'tindak_lanjut' => ['nullable', 'string', 'max:2000'],
            'hasil_akademik' => ['nullable', 'in:terpenuhi,belum_terpenuhi,Terpenuhi,Belum Terpenuhi'],
            'catatan_akademik' => ['nullable', 'string', 'max:1000'],
            'tampil_ke_mahasiswa' => ['nullable', 'boolean'],
            'berkas_hasil' => ['nullable', 'array'],
            'berkas_hasil.*' => ['in:Belum Diperiksa,Lengkap,Tidak Lengkap,belum_diperiksa,lengkap,tidak_lengkap'],
            'berkas_catatan' => ['nullable', 'array'],
            'berkas_catatan.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $raw = $this->input('kategori_hasil', []);
            $items = is_array($raw) ? $raw : [$raw];
            $allowed = [
                'persyaratan terpenuhi',
                'terpenuhi',
                'kendala berkas',
                'kendala cicilan',
                'cicilan',
                'kendala nilai',
            ];

            $hasConstraint = false;
            foreach ($items as $item) {
                $lower = strtolower(trim((string) $item));
                if (! in_array($lower, $allowed, true)) {
                    $validator->errors()->add('kategori_hasil', 'Kategori hasil pemeriksaan tidak valid.');

                    return;
                }

                if (PemeriksaanService::normalizeKategori((string) $item) !== Catatan::KATEGORI_TERPENUHI) {
                    $hasConstraint = true;
                }
            }

            if ($hasConstraint && trim((string) $this->input('catatan_pemeriksaan', '')) === '') {
                $validator->errors()->add(
                    'catatan_pemeriksaan',
                    'Catatan pemeriksaan wajib diisi apabila terdapat kendala.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_hasil.required' => 'Kategori hasil pemeriksaan wajib dipilih.',
            'catatan_pemeriksaan.max' => 'Catatan pemeriksaan maksimal 2000 karakter.',
            'tindak_lanjut.max' => 'Arahan tindak lanjut maksimal 2000 karakter.',
            'hasil_akademik.in' => 'Hasil pemeriksaan akademik tidak valid.',
            'catatan_akademik.max' => 'Catatan akademik maksimal 1000 karakter.',
            'berkas_hasil.*.in' => 'Status berkas tidak valid.',
        ];
    }
}
