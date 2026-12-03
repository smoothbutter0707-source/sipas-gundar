<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePendaftaran extends Model
{
    use HasFactory;

    public const STATUS_BELUM_DIBUKA = 'Belum Dibuka';

    public const STATUS_DIBUKA = 'Dibuka';

    public const STATUS_DITUTUP = 'Ditutup';

    protected $table = 'sipas_periode_pendaftaran';

    protected $primaryKey = 'sipas_periode_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_periode_nama',
        'sipas_periode_tanggal_mulai',
        'sipas_periode_tanggal_akhir',
        'sipas_periode_status',
        'sipas_periode_ditutup_manual',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_periode_tanggal_mulai' => 'date',
            'sipas_periode_tanggal_akhir' => 'date',
            'sipas_periode_ditutup_manual' => 'boolean',
        ];
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'sipas_periode_id', 'sipas_periode_id');
    }

    public function riwayatPeriode(): HasMany
    {
        return $this->hasMany(RiwayatPeriode::class, 'sipas_periode_id', 'sipas_periode_id');
    }
}
