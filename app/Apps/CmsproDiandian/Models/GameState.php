<?php

namespace App\Apps\CmsproDiandian\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameState extends BaseModel
{
    protected $table = 'app_cmspro_diandian_game_state';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'score',
        'star',
        'max_level',
        'auto_speed',
        'luck_time',
        'audio',
        'vibrate',
        'last_sync_time',
        'status',
    ];

    protected $casts = [
        'last_sync_time' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
        'score' => 'integer',
        'star' => 'integer',
        'max_level' => 'integer',
        'auto_speed' => 'integer',
        'luck_time' => 'integer',
        'audio' => 'integer',
        'vibrate' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 关联用户
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(GameUser::class, 'user_id');
    }
}
