<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketSidang extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'sipas_paket_sidang';

    protected $primaryKey = 'sipas_paket_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_paket_nama',
        'sipas_paket_materi',
        'sipas_paket_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_paket_materi' => 'array',
            'sipas_paket_aktif' => 'boolean',
        ];
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'sipas_paket_id', 'sipas_paket_id');
    }
}
