<?php

namespace App\Apps\CmsproSignin\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use App\Models\User;

class SignInRecord extends BaseModel
{
    protected $table = 'app_cmspro_signin_records';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'sign_date',
        'continuous_days',
        'reward_points',
        'treasure_triggered',
        'treasure_points',
        'slot_machine_triggered',
        'slot_machine_points',
        'source',
        'ip',
        'status',
    ];

    protected $casts = [
        'sign_date' => 'date:Y-m-d',
        'continuous_days' => 'integer',
        'reward_points' => 'integer',
        'treasure_triggered' => 'integer',
        'treasure_points' => 'integer',
        'slot_machine_triggered' => 'integer',
        'slot_machine_points' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 关联用户
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 根据用户ID和日期查询签到记录
     */
    public static function getByUserAndDate(int $userId, string $date): ?self
    {
        return static::where('user_id', $userId)
            ->where('sign_date', $date)
            ->where('status', 1)
            ->first();
    }

    /**
     * 获取用户最近一条签到记录
     */
    public static function getLatestByUser(int $userId): ?self
    {
        return static::where('user_id', $userId)
            ->where('status', 1)
            ->orderBy('sign_date', 'desc')
            ->first();
    }

    /**
     * 获取用户指定月份的签到记录
     */
    public static function getMonthlyByUser(int $userId, string $month): array
    {
        return static::where('user_id', $userId)
            ->where('status', 1)
            ->where('sign_date', 'like', $month . '%')
            ->orderBy('sign_date')
            ->get()
            ->toArray();
    }
}
