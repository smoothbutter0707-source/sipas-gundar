<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPeriode extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'sipas_riwayat_periode';

    protected $primaryKey = 'sipas_riwayat_periode_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_periode_id',
        'sipas_user_id',
        'sipas_riwayat_periode_sebelumnya',
        'sipas_riwayat_periode_status_baru',
        'sipas_riwayat_periode_keterangan',
        'sipas_riwayat_periode_tanggal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_riwayat_periode_tanggal' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePendaftaran::class, 'sipas_periode_id', 'sipas_periode_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }
}
