<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pendaftaran extends Model
{
    use HasFactory;

    public const JALUR_REGULER = 'Reguler';

    public const JALUR_TRANSFER = 'Transfer';

    public const KATEGORI_SKRIPSI = 'Skripsi';

    public const KATEGORI_KOMPREHENSIF = 'Komprehensif';

    public $timestamps = false;

    protected $table = 'sipas_pendaftaran';

    protected $primaryKey = 'sipas_pendaftaran_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_mahasiswa_id',
        'sipas_periode_id',
        'sipas_paket_id',
        'sipas_status_id',
        'sipas_pendaftaran_diubah_oleh',
        'sipas_pendaftaran_jalur',
        'sipas_pendaftaran_kategori_sidang',
        'sipas_pendaftaran_judul',
        'sipas_pendaftaran_dosen_pembimbing',
        'sipas_pendaftaran_dosen_pi',
        'sipas_pendaftaran_paket_snapshot',
        'sipas_pendaftaran_tanggal_daftar',
        'sipas_pendaftaran_diubah_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_pendaftaran_paket_snapshot' => 'array',
            'sipas_pendaftaran_tanggal_daftar' => 'datetime',
            'sipas_pendaftaran_diubah_pada' => 'datetime',
        ];
    }

    /**
     * Formatted submission code (SIPAS-YYYY-0001).
     */
    protected function kodePengajuan(): Attribute
    {
        return Attribute::get(function (): string {
            $year = $this->sipas_pendaftaran_tanggal_daftar?->format('Y') ?? now()->format('Y');

            return sprintf('SIPAS-%s-%04d', $year, (int) $this->sipas_pendaftaran_id);
        });
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'sipas_mahasiswa_id', 'sipas_mahasiswa_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePendaftaran::class, 'sipas_periode_id', 'sipas_periode_id');
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketSidang::class, 'sipas_paket_id', 'sipas_paket_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'sipas_status_id', 'sipas_status_id');
    }

    public function diubahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_pendaftaran_diubah_oleh', 'sipas_user_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }

    public function catatan(): HasMany
    {
        return $this->hasMany(Catatan::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }
}
