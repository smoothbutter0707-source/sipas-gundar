<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\Pendaftaran;
use App\Models\PeriodePendaftaran;
use App\Models\Status;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Fase2AuthAndPublicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_renders_seeded_content_and_pakets(): void
    {
        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('Selamat Datang di');
        $response->assertSee('Desain dan Manajemen Jaringan Komputer');
        $response->assertSee('Testing dan Implementasi Sistem');
    }

    public function test_guest_search_returns_strictly_nama_npm_and_status_only(): void
    {
        $user = User::factory()->create([
            'sipas_user_nama' => 'Aisyah Putri',
            'sipas_user_email' => 'aisyah.rahasia@gmail.com',
        ]);

        $mahasiswa = Mahasiswa::create([
            'sipas_user_id' => $user->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123123',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $periode = PeriodePendaftaran::create([
            'sipas_periode_nama' => 'Periode PTA 2026/2027',
            'sipas_periode_tanggal_mulai' => now()->subDay()->toDateString(),
            'sipas_periode_tanggal_akhir' => now()->addDays(10)->toDateString(),
            'sipas_periode_status' => PeriodePendaftaran::STATUS_DIBUKA,
        ]);

        $status = Status::where('sipas_status_nama', Status::MENUNGGU)->firstOrFail();

        Pendaftaran::create([
            'sipas_mahasiswa_id' => $mahasiswa->sipas_mahasiswa_id,
            'sipas_periode_id' => $periode->sipas_periode_id,
            'sipas_status_id' => $status->sipas_status_id,
            'sipas_pendaftaran_jalur' => Pendaftaran::JALUR_REGULER,
            'sipas_pendaftaran_kategori_sidang' => Pendaftaran::KATEGORI_SKRIPSI,
            'sipas_pendaftaran_judul' => 'Judul Skripsi Rahasia',
            'sipas_pendaftaran_dosen_pembimbing' => 'Dr. Astuti',
            'sipas_pendaftaran_tanggal_daftar' => now(),
            'sipas_pendaftaran_diubah_pada' => now(),
        ]);

        $response = $this->getJson(route('landing.search', ['q' => '10123123']));

        $response->assertOk();
        $response->assertExactJson([
            'query' => '10123123',
            'data' => [
                [
                    'nama' => 'Aisyah Putri',
                    'npm' => '10123123',
                    'status' => 'Menunggu',
                ],
            ],
        ]);
        $response->assertDontSee('aisyah.rahasia@gmail.com');
        $response->assertDontSee('Judul Skripsi Rahasia');
    }

    public function test_mahasiswa_can_self_register_with_pending_status(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Registrasi Mahasiswa')
            ->assertDontSee('Daftar Sebagai Admin')
            ->assertDontSee('Registrasi Admin');

        $this->get('/register/admin')->assertNotFound();

        $response = $this->post(route('registrasi.store'), [
            'nama' => 'Budi Santoso',
            'npm' => '10123999',
            'angkatan' => '2023',
            'email' => 'budi.santoso@gmail.com',
            'password' => 'rahasia123',
            'role' => 'Admin',
            'sipas_user_role' => 'Super Admin',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);

        $response->assertRedirect(route('register.success'));

        $this->assertDatabaseHas('sipas_users', [
            'sipas_user_nama' => 'Budi Santoso',
            'sipas_user_email' => 'budi.santoso@gmail.com',
            'sipas_user_role' => User::ROLE_MAHASISWA,
            'sipas_user_status_verifikasi' => User::STATUS_MENUNGGU,
            'sipas_user_aktif' => 1,
        ]);

        $this->assertDatabaseHas('sipas_mahasiswa', [
            'sipas_mahasiswa_npm' => '10123999',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);
    }

    public function test_mahasiswa_registration_validation_messages_are_indonesian(): void
    {
        $response = $this->from(route('register.mahasiswa'))->post(route('registrasi.store'), [
            'nama' => '',
            'npm' => '',
            'angkatan' => '',
            'email' => 'bukan-email',
            'password' => '123',
        ]);

        $response->assertRedirect(route('register.mahasiswa'));
        $response->assertSessionHasErrors([
            'nama' => 'Nama lengkap wajib diisi.',
            'npm' => 'NPM wajib diisi.',
            'angkatan' => 'Angkatan wajib dipilih.',
            'email' => 'Format email tidak valid.',
            'password' => 'Password minimal 8 karakter.',
        ]);
    }

    public function test_pending_mahasiswa_logs_in_to_status_verifikasi_and_is_blocked_from_dashboard(): void
    {
        $user = User::factory()->pending()->create([
            'sipas_user_email' => 'pending.mhs@gmail.com',
            'sipas_user_password' => Hash::make('password123'),
        ]);

        Mahasiswa::create([
            'sipas_user_id' => $user->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123888',
            'sipas_mahasiswa_angkatan' => 2023,
        ]);

        $loginResponse = $this->post(route('login.attempt'), [
            'email' => 'pending.mhs@gmail.com',
            'password' => 'password123',
        ]);

        $loginResponse->assertRedirect(route('mahasiswa.status-verifikasi'));
        $this->assertAuthenticatedAs($user);

        $this->get(route('mahasiswa.status-verifikasi'))
            ->assertOk()
            ->assertSee('Menunggu');

        $this->get(route('mahasiswa.dashboard'))
            ->assertRedirect(route('mahasiswa.status-verifikasi'));
    }

    public function test_inactive_user_cannot_login_and_is_forced_logged_out_if_deactivated(): void
    {
        $admin = User::factory()->admin()->create([
            'sipas_user_email' => 'admin.nonaktif@gunadarma.ac.id',
            'sipas_user_password' => Hash::make('password123'),
            'sipas_user_aktif' => false,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'admin.nonaktif@gunadarma.ac.id',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $activeAdmin = User::factory()->admin()->create([
            'sipas_user_email' => 'admin.aktif@gunadarma.ac.id',
            'sipas_user_password' => Hash::make('password123'),
            'sipas_user_aktif' => true,
        ]);

        $this->actingAs($activeAdmin);
        $activeAdmin->update(['sipas_user_aktif' => false]);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_can_verify_mahasiswa_registration_and_mahasiswa_can_access_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $mhsUser = User::factory()->pending()->create([
            'sipas_user_nama' => 'Siti Aminah',
            'sipas_user_email' => 'siti@gmail.com',
        ]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123777',
            'sipas_mahasiswa_angkatan' => 2022,
        ]);

        $this->actingAs($mhsUser)
            ->get(route('admin.registrasi.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.registrasi.index'))
            ->assertOk()
            ->assertSee('Siti Aminah');

        $this->actingAs($admin)
            ->post(route('admin.registrasi.verify', $mhsUser), [
                'tindakan' => 'setujui',
                'catatan_otomatis' => 'Nama sesuai, NPM sesuai, Angkatan sesuai, Status Mahasiswa aktif',
            ])
            ->assertRedirect(route('admin.registrasi.show', $mhsUser));

        $this->assertDatabaseHas('sipas_users', [
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
            'sipas_user_catatan_verifikasi' => 'Nama sesuai, NPM sesuai, Angkatan sesuai, Status Mahasiswa aktif',
        ]);

        $this->actingAs($mhsUser->fresh())
            ->get(route('mahasiswa.dashboard'))
            ->assertOk();
    }

    public function test_readonly_profile_displays_authenticated_user_only(): void
    {
        $mhsUser = User::factory()->create([
            'sipas_user_nama' => 'Citra Lestari',
            'sipas_user_email' => 'citra@gmail.com',
            'sipas_user_status_verifikasi' => User::STATUS_AKTIF,
        ]);
        Mahasiswa::create([
            'sipas_user_id' => $mhsUser->sipas_user_id,
            'sipas_mahasiswa_npm' => '10123666',
            'sipas_mahasiswa_angkatan' => 2022,
        ]);

        $this->actingAs($mhsUser)
            ->get(route('profil'))
            ->assertOk()
            ->assertSee('Citra Lestari')
            ->assertSee('10123666')
            ->assertSee('citra@gmail.com');

        $superAdmin = User::where('sipas_user_role', User::ROLE_SUPER_ADMIN)->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('super-admin.profil'))
            ->assertOk()
            ->assertSee($superAdmin->sipas_user_nama)
            ->assertSee($superAdmin->sipas_user_email);
    }

    public function test_authenticated_users_visiting_guest_routes_are_redirected_by_role_and_status(): void
    {
        $admin = User::factory()->admin()->create();
        $superAdmin = User::where('sipas_user_role', User::ROLE_SUPER_ADMIN)->firstOrFail();
        $aktifMhs = User::factory()->create(['sipas_user_status_verifikasi' => User::STATUS_AKTIF]);
        $pendingMhs = User::factory()->pending()->create();

        $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($superAdmin)->get(route('login'))->assertRedirect(route('super-admin.dashboard'));
        $this->actingAs($aktifMhs)->get(route('registrasi.show'))->assertRedirect(route('mahasiswa.dashboard'));
        $this->actingAs($pendingMhs)->get(route('login'))->assertRedirect(route('mahasiswa.status-verifikasi'));
    }

    public function test_landing_page_shows_dashboard_and_logout_for_authenticated_users(): void
    {
        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Login untuk mendaftar')
            ->assertDontSee('Buka Dashboard');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('landing'))
            ->assertOk()
            ->assertSee('Buka Dashboard')
            ->assertSee('Dashboard')
            ->assertSee('Logout')
            ->assertSee(route('admin.dashboard'));
    }
}
