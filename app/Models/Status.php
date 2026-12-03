<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    use HasFactory;

    public const MENUNGGU = 'Menunggu';

    public const DIPROSES = 'Diproses';

    public const PERLU_PERBAIKAN = 'Perlu Perbaikan';

    public const SELESAI = 'Selesai';

    public $timestamps = false;

    protected $table = 'sipas_status';

    protected $primaryKey = 'sipas_status_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_status_nama',
    ];

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'sipas_status_id', 'sipas_status_id');
    }

    public function riwayatStatusLama(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'sipas_status_lama_id', 'sipas_status_id');
    }

    public function riwayatStatusBaru(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'sipas_status_baru_id', 'sipas_status_id');
    }
}
