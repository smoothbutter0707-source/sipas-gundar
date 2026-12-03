<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Berkas extends Model
{
    use HasFactory;

    public const HASIL_BELUM_DIPERIKSA = 'Belum Diperiksa';

    public const HASIL_LENGKAP = 'Lengkap';

    public const HASIL_TIDAK_LENGKAP = 'Tidak Lengkap';

    public $timestamps = false;

    protected $table = 'sipas_berkas';

    protected $primaryKey = 'sipas_berkas_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_pendaftaran_id',
        'sipas_berkas_jenis',
        'sipas_berkas_nama_file',
        'sipas_berkas_file_path',
        'sipas_berkas_ukuran',
        'sipas_berkas_versi',
        'sipas_berkas_hasil',
        'sipas_berkas_catatan',
        'sipas_berkas_tanggal_upload',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_berkas_ukuran' => 'integer',
            'sipas_berkas_versi' => 'integer',
            'sipas_berkas_tanggal_upload' => 'datetime',
        ];
    }

    public function pendaftaran(): BelongsTo
    {
        return $this->belongsTo(Pendaftaran::class, 'sipas_pendaftaran_id', 'sipas_pendaftaran_id');
    }
}
