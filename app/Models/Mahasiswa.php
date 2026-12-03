<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Mahasiswa extends Model
{
    use HasFactory;

    protected $table = 'sipas_mahasiswa';

    protected $primaryKey = 'sipas_mahasiswa_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_user_id',
        'sipas_mahasiswa_npm',
        'sipas_mahasiswa_no_wa',
        'sipas_mahasiswa_angkatan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_mahasiswa_angkatan' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }

    public function pendaftaran(): HasMany
    {
        return $this->hasMany(Pendaftaran::class, 'sipas_mahasiswa_id', 'sipas_mahasiswa_id');
    }
}
