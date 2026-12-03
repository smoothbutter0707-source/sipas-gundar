<?php

namespace Tests\Feature;

use App\Models\Berkas;
use App\Models\Mahasiswa;
use App\Models\PaketSidang;
use App\Models\PeriodePendaftaran;
use App\Models\Status;
use App\Models\User;
use App\Services\PendaftaranService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Fase5EndToEndVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_pengajuan_multi_criteria_filters_and_sorting_work(): void
    {
        $admin = User::factory()->admin()->create();
        $periode = PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode PTA 2026',
            'sipas_periode_tanggal_mulai' => now()->subDays(5)->toDateString(),
            'sipas_periode_tanggal_akhir' => now()->addDays(10)->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);

        $paket = PaketSidang::firstOrFail();

        $mhs1User = User::factory()->create([
            'sipas_user_nama' => 'Zaki Pratama',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
        Mahasiswa::create([
            'sipas_user_id' => $mhs1User->sipas_user_id,
            'sipas_mahasiswa_npm' => '10122001',
            'sipas_mahasiswa_angkatan' => 2022,
        ]);

        $mhs2User = User::factory()->create([
            'sipas_user_nama' => 'Ani Wijaya',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
        Mahasiswa::create([
            'sipas_user_id' => $mhs2User->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123002',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $service = app(PendaftaranService::class);
        $files = [
            'krs' => UploadedFile::fake()->create('krs.pdf', 50, 'application/pdf'),
            'workshop' => UploadedFile::fake()->create('w.pdf', 50, 'application/pdf'),
            'kursus' => UploadedFile::fake()->create('k.pdf', 50, 'application/pdf'),
        ];

        $p1 = $service->createSubmission($mhs1User, [
            'jalur' => 'reguler',
            'jenis_sidang' => 'komprehensif',
            'paket_id' => $paket->sipas_paket_id,
        ], $files);

        $p2 = $service->createSubmission($mhs2User, [
            'jalur' => 'reguler',
            'jenis_sidang' => 'komprehensif',
            'paket_id' => $paket->sipas_paket_id,
        ], $files);

        // Admin reviews p1 with Kendala Nilai ONLY -> Diproses
        $this->actingAs($admin)
            ->post(route('admin.pengajuan.pemeriksaan.store', $p1), [
                'kategori_hasil' => ['Kendala nilai'],
                'catatan_pemeriksaan' => 'Nilai mata kuliah pilihan masih menunggu input SIA.',
            ])
            ->assertRedirect(route('admin.pengajuan.show', $p1));

        $this->assertEquals(Status::DIPROSES, $p1->fresh()->status->sipas_status_nama);

        // Admin updates individual berkas via PATCH JSON
        $berkasP2 = $p2->berkas()->firstOrFail();
        $this->actingAs($admin)
            ->patchJson(route('admin.pengajuan.berkas.update', [$p2, $berkasP2]), [
                'hasil' => 'Lengkap',
            ])
            ->assertOk()
            ->assertJsonFragment(['hasil' => Berkas::HASIL_LENGKAP]);

        // Filter by status, angkatan, kategori, and waktu (7 days)
        $this->actingAs($admin)
            ->get(route('admin.pengajuan.index', [
                'status' => 'Diproses',
                'angkatan' => '2022',
                'kategori' => 'Kendala nilai',
                'waktu' => '7',
                'sort_by' => 'nama',
                'sort_dir' => 'asc',
            ]))
            ->assertOk()
            ->assertSee('Zaki Pratama')
            ->assertDontSee('Ani Wijaya');
    }

    public function test_kendala_cicilan_sets_status_perlu_perbaikan_and_scheduler_closes_expired_period(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::where('sipas_user_role', User::ROLE_SUPER_ADMIN)->firstOrFail();

        $expiredPeriode = PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode Kedaluwarsa',
            'sipas_periode_tanggal_mulai' => now('Asia/Jakarta')->subDays(10)->toDateString(),
            'sipas_periode_tanggal_akhir' => now('Asia/Jakarta')->subDay()->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);

        $mhsUser = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123700',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $pendaftaran = app(PendaftaranService::class)->createSubmission(
            $mhsUser,
            [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => PaketSidang::firstOrFail()->sipas_paket_id,
            ],
            [
                'krs' => UploadedFile::fake()->create('krs.pdf', 50, 'application/pdf'),
                'workshop' => UploadedFile::fake()->create('w.pdf', 50, 'application/pdf'),
                'kursus' => UploadedFile::fake()->create('k.pdf', 50, 'application/pdf'),
            ]
        );

        $this->actingAs($admin)
            ->post(route('admin.pengajuan.pemeriksaan.store', $pendaftaran), [
                'kategori_hasil' => ['Kendala cicilan'],
                'catatan_pemeriksaan' => 'Terdapat tunggakan cicilan BPP.',
                'tindak_lanjut' => 'Lunasi cicilan terlebih dahulu di bagian keuangan.',
            ])
            ->assertRedirect(route('admin.pengajuan.show', $pendaftaran));

        $this->assertEquals(Status::PERLU_PERBAIKAN, $pendaftaran->fresh()->status->sipas_status_nama);

        // Run scheduler to auto-close expired period
        $this->artisan('sipas:sync-periode')->assertSuccessful();
        $this->assertEquals(PeriodePendaftaran::STATUS_DITUTUP, $expiredPeriode->fresh()->sipas_periode_status);
        $this->assertDatabaseHas('sipas_riwayat_periode', [
            'sipas_periode_id' => $expiredPeriode->sipas_periode_id,
            'sipas_user_id' => null,
            'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DITUTUP,
            'sipas_riwayat_periode_keterangan' => 'Ditutup otomatis',
        ]);

        // Super Admin can access all admin operational pages
        $this->actingAs($superAdmin)->get(route('super-admin.dashboard'))->assertOk();
        $this->actingAs($superAdmin)->get(route('super-admin.pengajuan.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('super-admin.pengajuan.show', $pendaftaran))->assertOk();
        $this->actingAs($superAdmin)->get(route('super-admin.laporan'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.registrasi.index'))->assertOk();
    }

    public function test_logout_clears_session_and_redirects_to_login(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
