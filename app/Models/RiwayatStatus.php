<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'sipas_riwayat_status';

    protected $primaryKey = 'sipas_riwayat_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_pendaftaran_id',
        'sipas_status_lama_id',
        'sipas_status_baru_id',
        'sipas_user_id',
        'sipas_riwayat_waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_riwayat_waktu' => 'datetime',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }

    public function statusLama(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'sipas_status_lama_id', 'sipas_status_id');
    }

    public function statusBaru(): BelongsTo
    {
        return $this->belongsTo(Status::class, 'sipas_status_baru_id', 'sipas_status_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }
}
