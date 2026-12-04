<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_MAHASISWA = 'Mahasiswa';

    public const ROLE_ADMIN = 'Admin';

    public const ROLE_SUPER_ADMIN = 'Super Admin';

    public const STATUS_MENUNGGU = 'Menunggu Verifikasi';

    public const STATUS_AKTIF = 'Aktif';

    public const STATUS_DITOLAK = 'Ditolak';

    protected $table = 'sipas_users';

    protected $primaryKey = 'sipas_user_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_user_nama',
        'sipas_user_email',
        'sipas_user_password',
        'sipas_user_role',
        'sipas_user_status_verifikasi',
        'sipas_user_aktif',
        'sipas_user_catatan_verifikasi',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'sipas_user_password',
    ];

    /**
     * Get the column name for the password attribute used by Laravel Auth.
     */
    public function getAuthPasswordName(): string
    {
        return 'sipas_user_password';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_user_password' => 'hashed',
            'sipas_user_aktif' => 'boolean',
        ];
    }

    /**
     * Formatted registration code (REG-YYYY-0001).
     */
    protected function kodeRegistrasi(): Attribute
    {
        return Attribute::get(function (): string {
            $year = $this->created_at?->format('Y') ?? now()->format('Y');

            return sprintf('REG-%s-%04d', $year, (int) $this->sipas_user_id);
        });
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function pendaftaranDiubah(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'sipas_pendaftaran_diubah_oleh', 'sipas_user_id');
    }

    public function catatan(): HasMany
    {
        return $this->hasMany(Catatan::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function logAktivitas(): HasMany
    {
        return $this->hasMany(LogAktivitas::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function riwayatPeriode(): HasMany
    {
        return $this->hasMany(RiwayatPeriode::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function landingPageContent(): HasMany
    {
        return $this->hasMany(LandingPageContent::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function isMahasiswa(): bool
    {
        return $this->sipas_user_role === self::ROLE_MAHASISWA;
    }

    public function isAdmin(): bool
    {
        return $this->sipas_user_role === self::ROLE_ADMIN;
    }

    public function isSuperAdmin(): bool
    {
        return $this->sipas_user_role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdminOrSuperAdmin(): bool
    {
        return in_array($this->sipas_user_role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    /**
     * Resolve the default dashboard route name based on user role and verification status.
     */
    public function dashboardRouteName(): string
    {
        if ($this->isSuperAdmin()) {
            return 'super-admin.dashboard';
        }

        if ($this->isAdmin()) {
            return 'admin.dashboard';
        }

        if ($this->sipas_user_status_verifikasi !== self::STATUS_AKTIF) {
            return 'mahasiswa.status-verifikasi';
        }

        return 'mahasiswa.dashboard';
    }
}
