<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogAktivitas extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'sipas_log_aktivitas';

    protected $primaryKey = 'sipas_log_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_user_id',
        'sipas_log_aksi',
        'sipas_log_waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sipas_log_waktu' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }
}
