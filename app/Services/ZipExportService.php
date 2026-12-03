<?php

namespace App\Services;

use App\Models\Pendaftaran;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

class ZipExportService
{
    /**
     * Build a ZIP archive containing latest PDF documents grouped per student folder ({NPM}_{Nama}/).
     *
     * @return array{path: string, filename: string}
     */
    public function createExportArchive(?string $angkatan = null): array
    {
        $query = Pendaftaran::query()
            ->with([
                'mahasiswa.user',
                'berkas' => fn ($q) => $q->orderByDesc('sipas_berkas_versi'),
            ]);

        if ($angkatan !== null && trim($angkatan) !== '') {
            $query->whereHas('mahasiswa', function ($q) use ($angkatan) {
                $q->where('sipas_mahasiswa_angkatan', (int) trim($angkatan));
            });
        }

        $submissions = $query->get();

        $exportDir = storage_path('app/private/sipas_exports');
        File::ensureDirectoryExists($exportDir);

        $suffix = ($angkatan !== null && trim($angkatan) !== '') ? 'angkatan_'.trim($angkatan) : 'semua_angkatan';
        $filename = sprintf('sipas_berkas_%s_%s.zip', $suffix, now()->format('Ymd_His'));
        $zipPath = $exportDir.DIRECTORY_SEPARATOR.$filename;

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip ZIP berkas pendaftaran.');
        }

        $addedCount = 0;

        foreach ($submissions as $pendaftaran) {
            $npm = $pendaftaran->mahasiswa?->sipas_mahasiswa_npm ?? 'tanpa_npm';
            $nama = $pendaftaran->mahasiswa?->user?->sipas_user_nama ?? 'mahasiswa';
            $folder = Str::slug("{$npm}_{$nama}", '_');
            if ($submissions->where('sipas_mahasiswa_id', $pendaftaran->sipas_mahasiswa_id)->count() > 1) {
                $folder .= "_{$pendaftaran->kode_pengajuan}";
            }

            $latestBerkas = $pendaftaran->berkas
                ->groupBy('sipas_berkas_jenis')
                ->map(fn ($group) => $group->sortByDesc('sipas_berkas_versi')->first());

            foreach ($latestBerkas as $berkas) {
                if ($berkas === null || ! Storage::disk('local')->exists($berkas->sipas_berkas_file_path)) {
                    continue;
                }

                $absoluteFile = Storage::disk('local')->path($berkas->sipas_berkas_file_path);
                $safeJenis = Str::slug($berkas->sipas_berkas_jenis, '_');
                $entryName = "{$folder}/{$safeJenis}_v{$berkas->sipas_berkas_versi}.pdf";

                if ($zip->addFile($absoluteFile, $entryName)) {
                    $addedCount++;
                }
            }
        }

        $zip->close();

        if ($addedCount === 0) {
            File::delete($zipPath);

            throw ValidationException::withMessages([
                'angkatan' => 'Tidak ada berkas yang dapat diekspor untuk filter angkatan tersebut.',
            ]);
        }

        return [
            'path' => $zipPath,
            'filename' => $filename,
        ];
    }
}
