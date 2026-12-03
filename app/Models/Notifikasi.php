<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'sipas_notifikasi';

    protected $primaryKey = 'sipas_notifikasi_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_user_id',
        'sipas_pendaftaran_id',
        'sipas_notifikasi_judul',
        'sipas_notifikasi_pesan',
        'sipas_notifikasi_sudah_dibaca',
        'sipas_notifikasi_tanggal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_notifikasi_sudah_dibaca' => 'boolean',
            'sipas_notifikasi_tanggal' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }
}
