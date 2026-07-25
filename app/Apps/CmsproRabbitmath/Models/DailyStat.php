<?php

namespace App\Apps\CmsproRabbitmath\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStat extends Model
{
    protected $table = 'app_cmspro_rabbitmath_daily_stats';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'stat_date',
        'rounds_played',
        'rounds_passed',
        'correct_count',
        'total_count',
        'avg_duration',
        'bonus_claimed',
        'target_achieved',
        'target_achieved_at',
    ];

    protected $casts = [
        'stat_date' => 'date',
        'avg_duration' => 'decimal:2',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'target_achieved_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function gameUser(): BelongsTo
    {
        return $this->belongsTo(GameUser::class, 'user_id', 'user_id');
    }
}
