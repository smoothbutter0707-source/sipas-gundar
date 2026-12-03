<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandingPageContent extends Model
{
    use HasFactory;

    protected $table = 'sipas_landing_page_content';

    protected $primaryKey = 'sipas_landing_content_id';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'sipas_landing_content_key',
        'sipas_landing_content_judul',
        'sipas_landing_content_isi',
        'sipas_user_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sipas_user_id', 'sipas_user_id');
    }
}
