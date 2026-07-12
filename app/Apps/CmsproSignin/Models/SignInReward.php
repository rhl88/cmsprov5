<?php

namespace App\Apps\CmsproSignin\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class SignInReward extends BaseModel
{
    protected $table = 'app_cmspro_signin_rewards';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'day',
        'points',
        'points_type_id',
        'sort',
        'status',
    ];

    protected $casts = [
        'day' => 'integer',
        'points' => 'integer',
        'points_type_id' => 'integer',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 获取所有启用的奖励配置，按天数索引
     */
    public static function getEnabledRewards(): array
    {
        return static::where('status', 1)
            ->orderBy('day')
            ->get()
            ->keyBy('day')
            ->toArray();
    }

    /**
     * 根据连续天数获取奖励积分
     */
    public static function getPointsByDay(int $day, int $defaultPoints = 5): int
    {
        // 7天循环：超过7天则取余数
        $cycleDay = (($day - 1) % 7) + 1;

        $reward = static::where('day', $cycleDay)
            ->where('status', 1)
            ->first();

        return $reward ? $reward->points : $defaultPoints;
    }
}
