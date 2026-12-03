<?php

namespace App\Http\Requests\Mahasiswa;

use App\Services\PendaftaranService;
use Illuminate\Foundation\Http\FormRequest;

class StorePendaftaranRequest extends FormRequest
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
        $jalur = (string) $this->input('jalur', 'reguler');
        $jenisSidang = (string) $this->input('jenis_sidang', 'skripsi');
        $requiredSlots = PendaftaranService::requiredSlotKeys($jalur, $jenisSidang);

        $rules = [
            'jalur' => ['required', 'in:reguler,transfer,Reguler,Transfer'],
            'jenis_sidang' => ['required', 'in:skripsi,komprehensif,Skripsi,Komprehensif'],
            'dosen_pembimbing' => ['required_if:jenis_sidang,skripsi,Skripsi', 'nullable', 'string', 'max:50'],
            'judul_skripsi' => ['required_if:jenis_sidang,skripsi,Skripsi', 'nullable', 'string', 'max:255'],
            'pembimbing_pi' => ['required_if:jalur,transfer,Transfer', 'nullable', 'string', 'max:50'],
            'paket_id' => ['required_if:jenis_sidang,komprehensif,Komprehensif', 'nullable', 'integer', 'exists:sipas_paket_sidang,sipas_paket_id'],
            'konfirmasi' => ['accepted'],
            'files' => ['required', 'array'],
        ];

        foreach ($requiredSlots as $slotKey) {
            $rules["files.{$slotKey}"] = [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:10240',
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'jalur.required' => 'Jalur pendaftaran wajib dipilih.',
            'jalur.in' => 'Jalur pendaftaran tidak valid.',
            'jenis_sidang.required' => 'Jenis sidang wajib dipilih.',
            'jenis_sidang.in' => 'Jenis sidang tidak valid.',
            'dosen_pembimbing.required_if' => 'Nama dosen pembimbing wajib diisi untuk sidang Skripsi.',
            'dosen_pembimbing.max' => 'Nama dosen pembimbing maksimal 50 karakter.',
            'judul_skripsi.required_if' => 'Judul skripsi wajib diisi untuk sidang Skripsi.',
            'judul_skripsi.max' => 'Judul skripsi maksimal 255 karakter.',
            'pembimbing_pi.required_if' => 'Nama pembimbing penulisan ilmiah wajib diisi untuk jalur Transfer.',
            'pembimbing_pi.max' => 'Nama pembimbing penulisan ilmiah maksimal 50 karakter.',
            'paket_id.required_if' => 'Paket materi Komprehensif wajib dipilih.',
            'paket_id.exists' => 'Paket materi Komprehensif tidak ditemukan.',
            'konfirmasi.accepted' => 'Anda harus menyetujui pernyataan konfirmasi sebelum mengirim pengajuan.',
            'files.required' => 'Berkas persyaratan wajib diunggah.',
        ];

        foreach (PendaftaranService::SLOT_LABELS as $slotKey => $label) {
            $messages["files.{$slotKey}.required"] = "Berkas {$label} wajib diunggah.";
            $messages["files.{$slotKey}.file"] = "Berkas {$label} tidak valid.";
            $messages["files.{$slotKey}.mimes"] = "Berkas {$label} harus berformat PDF.";
            $messages["files.{$slotKey}.mimetypes"] = "Berkas {$label} harus berformat PDF.";
            $messages["files.{$slotKey}.max"] = "Ukuran berkas {$label} maksimal 10 MB.";
        }

        return $messages;
    }
}
