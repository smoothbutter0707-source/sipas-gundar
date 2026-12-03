<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\PaketSidang;
use App\Models\PeriodePendaftaran;
use App\Models\User;
use App\Services\PendaftaranService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class Fase4ManagementAndUtilityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = User::where('sipas_user_role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        $this->admin = User::factory()->admin()->create([
            'sipas_user_nama' => 'Andi Admin',
            'sipas_user_email' => 'andi.admin@gunadarma.ac.id',
        ]);
    }

    public function test_super_admin_can_manage_admin_accounts_and_admin_cannot(): void
    {
        $this->actingAs($this->admin)
            ->get(route('super-admin.admin.index'))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.admin.store'), [
                'nama' => 'Staf Baru',
                'email' => 'staf.baru@gunadarma.ac.id',
                'password' => 'password123',
            ])
            ->assertRedirect(route('super-admin.manajemen-admin'));

        $createdAdmin = User::where('sipas_user_email', 'staf.baru@gunadarma.ac.id')->firstOrFail();
        $this->assertTrue($createdAdmin->sipas_user_aktif);

        $this->actingAs($this->superAdmin)
            ->put(route('super-admin.admin.update', $createdAdmin), [
                'nama' => 'Staf Diubah',
                'email' => 'staf.diubah@gunadarma.ac.id',
            ])
            ->assertRedirect(route('super-admin.manajemen-admin'));

        $this->assertDatabaseHas('sipas_users', [
            'sipas_user_id' => $createdAdmin->sipas_user_id,
            'sipas_user_nama' => 'Staf Diubah',
            'sipas_user_email' => 'staf.diubah@gunadarma.ac.id',
        ]);

        $this->actingAs($this->superAdmin)
            ->patch(route('super-admin.admin.toggle-status', $createdAdmin))
            ->assertRedirect(route('super-admin.manajemen-admin'));

        $this->assertFalse($createdAdmin->fresh()->sipas_user_aktif);
    }

    public function test_paket_komprehensif_requires_exact_3_subjects_and_preserves_old_snapshots(): void
    {
        $paket1 = PaketSidang::orderBy('sipas_paket_id')->firstOrFail();
        $paket2 = PaketSidang::orderBy('sipas_paket_id')->skip(1)->firstOrFail();
        $paket3 = PaketSidang::orderBy('sipas_paket_id')->skip(2)->firstOrFail();

        $mhsUser = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123555',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode Aktif',
            'sipas_periode_tanggal_mulai' => now()->subDay()->toDateString(),
            'sipas_periode_tanggal_akhir' => now()->addDays(10)->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);

        $pendaftaran = app(PendaftaranService::class)->createSubmission(
            $mhsUser,
            [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => $paket1->sipas_paket_id,
            ],
            [
                'krs' => UploadedFile::fake()->create('krs.pdf', 50, 'application/pdf'),
                'workshop' => UploadedFile::fake()->create('w.pdf', 50, 'application/pdf'),
                'kursus' => UploadedFile::fake()->create('k.pdf', 50, 'application/pdf'),
            ]
        );

        $originalSnapshot = $pendaftaran->sipas_pendaftaran_paket_snapshot;

        // Invalid: only 2 subjects in Paket 1
        $this->actingAs($this->superAdmin)
            ->put(route('super-admin.paket-komprehensif.update'), [
                'pakets' => [
                    $paket1->sipas_paket_id => ['materi' => ['A', 'B']],
                    $paket2->sipas_paket_id => ['materi' => $paket2->sipas_paket_materi],
                    $paket3->sipas_paket_id => ['materi' => $paket3->sipas_paket_materi],
                ],
            ])
            ->assertSessionHasErrors("pakets.{$paket1->sipas_paket_id}.materi");

        // Valid: 3 subjects per package
        $this->actingAs($this->superAdmin)
            ->put(route('super-admin.paket-komprehensif.update'), [
                'pakets' => [
                    $paket1->sipas_paket_id => ['materi' => ['Matkul Baru 1', 'Matkul Baru 2', 'Matkul Baru 3']],
                    $paket2->sipas_paket_id => ['materi' => $paket2->sipas_paket_materi],
                    $paket3->sipas_paket_id => ['materi' => $paket3->sipas_paket_materi],
                ],
            ])
            ->assertRedirect(route('super-admin.paket-komprehensif'));

        $this->assertEquals(['Matkul Baru 1', 'Matkul Baru 2', 'Matkul Baru 3'], $paket1->fresh()->sipas_paket_materi);
        $this->assertEquals($originalSnapshot, $pendaftaran->fresh()->sipas_pendaftaran_paket_snapshot);
    }

    public function test_periode_overlap_validation_scheduler_sync_and_manual_close(): void
    {
        $today = now('Asia/Jakarta')->toDateString();
        $nextWeek = now('Asia/Jakarta')->addDays(7)->toDateString();

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.periode.store'), [
                'nama' => 'Periode PTA 2026',
                'tanggal_mulai' => $today,
                'tanggal_akhir' => $nextWeek,
            ])
            ->assertRedirect(route('super-admin.periode.index'));

        $periode = PeriodePendaftaran::firstOrFail();
        $this->assertEquals(PeriodePendaftaran::STATUS_BELUM_DIBUKA, $periode->sipas_periode_status);

        // Overlapping dates must be rejected
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.periode.store'), [
                'nama' => 'Periode Tabrakan',
                'tanggal_mulai' => $today,
                'tanggal_akhir' => $nextWeek,
            ])
            ->assertSessionHasErrors('tanggal_mulai');

        // Scheduler opens eligible period automatically
        $this->artisan('sipas:sync-periode')->assertSuccessful();
        $this->assertEquals(PeriodePendaftaran::STATUS_DIBUKA, $periode->fresh()->sipas_periode_status);
        $this->assertDatabaseHas('sipas_riwayat_periode', [
            'sipas_periode_id' => $periode->sipas_periode_id,
            'sipas_user_id' => null,
            'sipas_riwayat_periode_status_baru' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);

        // Manual close sets ditutup_manual = true; scheduler must NOT reopen it
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.periode.close', $periode))
            ->assertRedirect(route('super-admin.periode.index'));

        $this->assertEquals(PeriodePendaftaran::STATUS_DITUTUP, $periode->fresh()->sipas_periode_status);
        $this->assertTrue($periode->fresh()->sipas_periode_ditutup_manual);

        $this->artisan('sipas:sync-periode')->assertSuccessful();
        $this->assertEquals(PeriodePendaftaran::STATUS_DITUTUP, $periode->fresh()->sipas_periode_status);

        // Super Admin can also manually open a non-expired period or sync from UI
        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.periode.open', $periode))
            ->assertRedirect(route('super-admin.periode.index'));

        $this->assertEquals(PeriodePendaftaran::STATUS_DIBUKA, $periode->fresh()->sipas_periode_status);
        $this->assertFalse($periode->fresh()->sipas_periode_ditutup_manual);

        $this->actingAs($this->superAdmin)
            ->post(route('super-admin.periode.sync'))
            ->assertRedirect(route('super-admin.periode.index'));
    }

    public function test_admin_can_update_landing_page_content_and_view_dashboard_and_export_zip(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.kelola-website.update'), [
                'label_prodi' => 'Prodi Sistem Informasi FIKTI',
                'hero_judul' => 'Judul Baru SIPAS',
                'hero_deskripsi' => 'Deskripsi Baru SIPAS',
                'hero_cta' => 'Masuk Sekarang',
                'search_placeholder' => 'Cari Nama/NPM',
                'footer_kiri' => 'SIPAS 2026',
                'footer_kanan' => 'Universitas Gunadarma',
            ])
            ->assertRedirect(route('admin.kelola-website'));

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Judul Baru SIPAS');

        // Create submission to verify Dashboard, Laporan, and ZIP export
        $mhsUser = User::factory()->create([
            'sipas_user_nama' => 'Raka Pratama',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123444',
            'sipas_mahasiswa_angkatan' => 2021,
        ]);
        PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode Test',
            'sipas_periode_tanggal_mulai' => now()->subDay()->toDateString(),
            'sipas_periode_tanggal_akhir' => now()->addDays(5)->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);
        $paket = PaketSidang::firstOrFail();

        app(PendaftaranService::class)->createSubmission(
            $mhsUser,
            [
                'jalur' => 'reguler',
                'jenis_sidang' => 'komprehensif',
                'paket_id' => $paket->sipas_paket_id,
            ],
            [
                'krs' => UploadedFile::fake()->create('krs.pdf', 50, 'application/pdf'),
                'workshop' => UploadedFile::fake()->create('workshop.pdf', 50, 'application/pdf'),
                'kursus' => UploadedFile::fake()->create('kursus.pdf', 50, 'application/pdf'),
            ]
        );

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Raka Pratama');

        $this->actingAs($this->admin)
            ->get(route('admin.laporan', ['angkatan' => '2021']))
            ->assertOk()
            ->assertSee('10123444');

        $zipResponse = $this->actingAs($this->admin)
            ->get(route('admin.laporan.export-zip', ['angkatan' => '2021']));

        $zipResponse->assertOk();
        $zipFile = $zipResponse->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipFile) === true);
        $this->assertEquals(3, $zip->numFiles);
        $this->assertStringStartsWith('10123444_raka_pratama/', $zip->getNameIndex(0));
        $zip->close();
    }

    public function test_mahasiswa_notifications_mark_as_read_and_authorization(): void
    {
        $mhsA = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsA->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123111',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $mhsB = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsB->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123222',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $notif = Notifikasi::create([
            'sipas_user_id' => $mhsA->sipas_user_id,
            'sipas_notifikasi_judul' => 'Status diperbarui',
            'sipas_notifikasi_pesan' => 'Pengajuan sedang diproses.',
            'sipas_notifikasi_sudah_dibaca' => false,
            'sipas_notifikasi_tanggal' => now(),
        ]);

        $this->actingAs($mhsB)
            ->patch(route('mahasiswa.notifikasi.read', $notif))
            ->assertForbidden();

        $this->actingAs($mhsA)
            ->patch(route('mahasiswa.notifikasi.read', $notif))
            ->assertRedirect(route('mahasiswa.notifikasi'));

        $this->assertTrue($notif->fresh()->sipas_notifikasi_sudah_dibaca);
    }
}
