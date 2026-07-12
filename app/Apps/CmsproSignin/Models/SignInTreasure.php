<?php

namespace App\Apps\CmsproSignin\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class SignInTreasure extends BaseModel
{
    protected $table = 'app_cmspro_signin_treasures';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'min_points',
        'max_points',
        'probability',
        'points_type_id',
        'sort',
        'status',
    ];

    protected $casts = [
        'min_points' => 'integer',
        'max_points' => 'integer',
        'probability' => 'decimal:2',
        'points_type_id' => 'integer',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 随机抽取一个宝箱（按概率加权）
     */
    public static function drawRandom(): ?self
    {
        $treasures = static::where('status', 1)
            ->orderBy('sort')
            ->get();

        if ($treasures->isEmpty()) {
            return null;
        }

        $rand = mt_rand(1, 10000) / 100; // 0.01 - 100.00
        $cumulative = 0;

        foreach ($treasures as $treasure) {
            $cumulative += (float) $treasure->probability;
            if ($rand <= $cumulative) {
                return $treasure;
            }
        }

        // 如果概率总和不足100%，可能未命中任何宝箱
        return null;
    }

    /**
     * 获取宝箱随机积分
     */
    public function getRandomPoints(): int
    {
        if ($this->min_points >= $this->max_points) {
            return $this->min_points;
        }

        return mt_rand($this->min_points, $this->max_points);
    }
}
