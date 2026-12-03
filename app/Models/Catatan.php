<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Catatan extends Model
{
    use HasFactory;

    public const KATEGORI_TERPENUHI = 'Terpenuhi';

    public const KATEGORI_KENDALA_BERKAS = 'Kendala Berkas';

    public const KATEGORI_CICILAN = 'Cicilan';

    public const KATEGORI_KENDALA_NILAI = 'Kendala Nilai';

    public $timestamps = false;

    protected $table = 'sipas_catatan';

    protected $primaryKey = 'sipas_catatan_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_pendaftaran_id',
        'sipas_user_id',
        'sipas_catatan_kategori',
        'sipas_catatan_isi',
        'sipas_catatan_tindak_lanjut',
        'sipas_catatan_tampil_ke_mahasiswa',
        'sipas_catatan_tanggal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_catatan_tampil_ke_mahasiswa' => 'boolean',
            'sipas_catatan_tanggal' => 'datetime',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }
}
