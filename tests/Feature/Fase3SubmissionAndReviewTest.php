<?php

namespace Tests\Feature;

use App\Models\Berkas;
use App\Models\Mahasiswa;
use App\Models\PaketSidang;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase3SubmissionAndReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswaUser;

    private Mahasiswa $mahasiswa;

    private User $adminUser;

    private PeriodePendaftaran $periode;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->mahasiswaUser = User::factory()->create([
            'sipas_user_nama' => 'Aisyah Putri',
            'sipas_user_email' => 'aisyah@gmail.com',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);

        $this->mahasiswa = Mahasiswa::create([
            'sipas_user_id' => $this->mahasiswaUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123123',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $this->adminUser = User::factory()->admin()->create([
            'sipas_user_nama' => 'Andi Pratama',
            'sipas_user_email' => 'andi.admin@gunadarma.ac.id',
        ]);

        $this->periode = PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode PTA 2026/2027',
            'sipas_periode_tanggal_mulai' => now()->subDays(2)->toDateString(),
            'sipas_periode_tanggal_akhir' => now()->addDays(14)->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);
    }

    private function fakePdf(string $name, int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    public function test_mahasiswa_can_submit_reguler_skripsi_with_private_pdfs(): void
    {
        $response = $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'reguler',
                'jenis_sidang' => 'skripsi',
                'dosen_pembimbing' => 'Dr. Astuti',
                'judul_skripsi' => 'Sistem Informasi Pendaftaran Sidang',
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $this->fakePdf('krs.pdf'),
                    'workshop' => $this->fakePdf('workshop.pdf'),
                    'kursus' => $this->fakePdf('kursus.pdf'),
                    'manual_book' => $this->fakePdf('manual.pdf'),
                    'poster' => $this->fakePdf('poster.pdf'),
                ],
            ]);

        $pendaftaran = Pendaftaran::firstOrFail();
        $response->assertRedirect(route('mahasiswa.riwayat.show', $pendaftaran));

        $this->assertEquals(Pendaftaran::JALUR_REGULER, $pendaftaran->sipas_pendaftaran_jalur);
        $this->assertEquals(Pendaftaran::KATEGORI_SKRIPSI, $pendaftaran->sipas_pendaftaran_kategori_sidang);
        $this->assertEquals(Status::MENUNGGU, $pendaftaran->status->sipas_status_nama);
        $this->assertCount(5, $pendaftaran->berkas);

        foreach ($pendaftaran->berkas as $berkas) {
            $this->assertEquals(1, $berkas->sipas_berkas_versi);
            $this->assertEquals(Berkas::HASIL_BELUM_DIPERIKSA, $berkas->sipas_berkas_hasil);
            Storage::disk('local')->assertExists($berkas->sipas_berkas_file_path);
        }
    }

    public function test_mahasiswa_can_submit_transfer_komprehensif_with_snapshot(): void
    {
        $paket = PaketSidang::firstOrFail();

        $response = $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'transfer',
                'jenis_sidang' => 'komprehensif',
                'pembimbing_pi' => 'Dr. Ari Wibowo',
                'paket_id' => $paket->sipas_paket_id,
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $this->fakePdf('krs.pdf'),
                    'workshop' => $this->fakePdf('workshop.pdf'),
                    'kursus' => $this->fakePdf('kursus.pdf'),
                    'penyetaraan_pi' => $this->fakePdf('pi.pdf'),
                    'ijazah_transfer' => $this->fakePdf('ijazah.pdf'),
                    'konversi_nilai' => $this->fakePdf('konversi.pdf'),
                    'transkrip_d3' => $this->fakePdf('transkrip.pdf'),
                ],
            ]);

        $pendaftaran = Pendaftaran::firstOrFail();
        $response->assertRedirect(route('mahasiswa.riwayat.show', $pendaftaran));

        $this->assertCount(7, $pendaftaran->berkas);
        $this->assertEquals($paket->sipas_paket_nama, $pendaftaran->sipas_pendaftaran_paket_snapshot['nama']);
        $this->assertEquals($paket->sipas_paket_materi, $pendaftaran->sipas_pendaftaran_paket_snapshot['materi']);
    }

    public function test_submission_blocked_when_period_closed_and_rejects_invalid_or_oversized_files(): void
    {
        $oversizedPdf = UploadedFile::fake()->create('krs.pdf', 10241, 'application/pdf');
        $notPdf = UploadedFile::fake()->create('workshop.jpg', 100, 'image/jpeg');

        $this->actingAs($this->mahasiswaUser)
            ->from(route('mahasiswa.pengajuan.create'))
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => PaketSidang::firstOrFail()->sipas_paket_id,
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $oversizedPdf,
                    'workshop' => $notPdf,
                    'kursus' => $this->fakePdf('kursus.pdf'),
                ],
            ])
            ->assertSessionHasErrors([
                'files.krs' => 'Ukuran berkas KRS maksimal 10 MB.',
                'files.workshop' => 'Berkas Sertifikat Workshop harus berformat PDF.',
            ]);

        $this->periode->update(['sipas_periode_status' => PeriodePendaftaran::STATUS_DITUTUP]);

        $this->actingAs($this->mahasiswaUser)
            ->get(route('mahasiswa.pengajuan.create'))
            ->assertRedirect(route('mahasiswa.pengajuan.index'));

        $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => PaketSidang::firstOrFail()->sipas_paket_id,
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $this->fakePdf('krs.pdf'),
                    'workshop' => $this->fakePdf('workshop.pdf'),
                    'kursus' => $this->fakePdf('kursus.pdf'),
                ],
            ])
            ->assertSessionHasErrors('pengajuan');
    }

    public function test_policy_prevents_other_mahasiswa_from_viewing_or_downloading_files(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => PaketSidang::firstOrFail()->sipas_paket_id,
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $this->fakePdf('krs.pdf'),
                    'workshop' => $this->fakePdf('workshop.pdf'),
                    'kursus' => $this->fakePdf('kursus.pdf'),
                ],
            ]);

        $pendaftaran = Pendaftaran::firstOrFail();
        $berkas = $pendaftaran->berkas()->firstOrFail();

        $otherUser = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        Mahasiswa::create([
            'sipas_user_id' => $otherUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123999',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $this->actingAs($otherUser)
            ->get(route('mahasiswa.riwayat.show', $pendaftaran))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->get(route('berkas.download', $berkas))
            ->assertForbidden();

        $this->actingAs($this->mahasiswaUser)
            ->get(route('berkas.download', $berkas))
            ->assertOk();

        $this->actingAs($this->adminUser)
            ->get(route('berkas.download', $berkas))
            ->assertOk();
    }

    public function test_admin_review_priority_and_mahasiswa_reupload_even_when_period_closed(): void
    {
        $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.pengajuan.store'), [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => PaketSidang::firstOrFail()->sipas_paket_id,
                'konfirmasi' => '1',
                'files' => [
                    'krs' => $this->fakePdf('krs.pdf'),
                    'workshop' => $this->fakePdf('workshop.pdf'),
                    'kursus' => $this->fakePdf('kursus.pdf'),
                ],
            ]);

        $pendaftaran = Pendaftaran::firstOrFail();
        $krsBerkas = $pendaftaran->berkas()->where('sipas_berkas_jenis', 'KRS')->firstOrFail();
        $workshopBerkas = $pendaftaran->berkas()->where('sipas_berkas_jenis', 'Sertifikat Workshop')->firstOrFail();
        $kursusBerkas = $pendaftaran->berkas()->where('sipas_berkas_jenis', 'Sertifikat Kursus')->firstOrFail();

        // Start review -> Diproses
        $this->actingAs($this->adminUser)
            ->post(route('admin.pengajuan.start-review', $pendaftaran))
            ->assertRedirect(route('admin.pengajuan.show', $pendaftaran));

        $this->assertEquals(Status::DIPROSES, $pendaftaran->fresh()->status->sipas_status_nama);

        // Missing catatan when kendala exists -> validation error
        $this->actingAs($this->adminUser)
            ->post(route('admin.pengajuan.pemeriksaan.store', $pendaftaran), [
                'kategori_hasil' => ['Kendala berkas'],
                'catatan_pemeriksaan' => '',
            ])
            ->assertSessionHasErrors('catatan_pemeriksaan');

        // Kendala Berkas + Kendala Nilai -> Priority 1 => Perlu Perbaikan
        $this->actingAs($this->adminUser)
            ->post(route('admin.pengajuan.pemeriksaan.store', $pendaftaran), [
                'berkas_hasil' => [
                    $krsBerkas->sipas_berkas_id => 'Tidak Lengkap',
                    $workshopBerkas->sipas_berkas_id => 'Lengkap',
                    $kursusBerkas->sipas_berkas_id => 'Lengkap',
                ],
                'berkas_catatan' => [
                    $krsBerkas->sipas_berkas_id => 'KRS tidak terbaca, unggah ulang.',
                ],
                'hasil_akademik' => 'belum_terpenuhi',
                'catatan_akademik' => 'Nilai PI masih proses.',
                'kategori_hasil' => ['Kendala berkas', 'Kendala nilai'],
                'catatan_pemeriksaan' => 'KRS buram dan ada kendala nilai sementara.',
                'tindak_lanjut' => 'Unggah ulang KRS yang jelas.',
            ])
            ->assertRedirect(route('admin.pengajuan.show', $pendaftaran));

        $pendaftaran->refresh();
        $this->assertEquals(Status::PERLU_PERBAIKAN, $pendaftaran->status->sipas_status_nama);
        $this->assertEquals(Berkas::HASIL_TIDAK_LENGKAP, $krsBerkas->fresh()->sipas_berkas_hasil);

        // Close period -> reupload MUST still succeed and auto-transition status to Diproses
        $this->periode->update(['sipas_periode_status' => PeriodePendaftaran::STATUS_DITUTUP]);

        $this->actingAs($this->mahasiswaUser)
            ->post(route('mahasiswa.berkas.reupload', [$pendaftaran, $krsBerkas]), [
                'berkas' => $this->fakePdf('krs_revisi.pdf'),
            ])
            ->assertRedirect(route('mahasiswa.riwayat.show', $pendaftaran));

        $pendaftaran->refresh();
        $this->assertEquals(Status::DIPROSES, $pendaftaran->status->sipas_status_nama);
        $this->assertEquals(Berkas::HASIL_TIDAK_LENGKAP, $krsBerkas->fresh()->sipas_berkas_hasil);

        $v2 = Berkas::query()
            ->where('sipas_pendaftaran_id', $pendaftaran->sipas_pendaftaran_id)
            ->where('sipas_berkas_jenis', 'KRS')
            ->where('sipas_berkas_versi', 2)
            ->firstOrFail();

        $this->assertEquals(Berkas::HASIL_BELUM_DIPERIKSA, $v2->sipas_berkas_hasil);
        Storage::disk('local')->assertExists($v2->sipas_berkas_file_path);

        // Admin verifies v2 as Lengkap & Persyaratan terpenuhi -> Selesai (catatan optional)
        $this->actingAs($this->adminUser)
            ->post(route('admin.pengajuan.pemeriksaan.store', $pendaftaran), [
                'berkas_hasil' => [
                    $v2->sipas_berkas_id => 'Lengkap',
                ],
                'hasil_akademik' => 'terpenuhi',
                'kategori_hasil' => ['Persyaratan terpenuhi'],
                'catatan_pemeriksaan' => '',
            ])
            ->assertRedirect(route('admin.pengajuan.show', $pendaftaran));

        $this->assertEquals(Status::SELESAI, $pendaftaran->fresh()->status->sipas_status_nama);
    }
}
