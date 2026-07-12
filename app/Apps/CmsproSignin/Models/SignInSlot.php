<?php

namespace App\Apps\CmsproSignin\Models;

use App\Enums\Status;
use App\Models\BaseModel;

class SignInSlot extends BaseModel
{
    protected $table = 'app_cmspro_signin_slots';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'symbol',
        'name',
        'icon',
        'three_match_min',
        'three_match_max',
        'two_match_points',
        'weight',
        'points_type_id',
        'sort',
        'status',
    ];

    protected $casts = [
        'three_match_min' => 'integer',
        'three_match_max' => 'integer',
        'two_match_points' => 'integer',
        'weight' => 'integer',
        'points_type_id' => 'integer',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 按权重随机抽取一个图案（单轴）
     */
    public static function drawWeightedRandom(): ?self
    {
        $slots = static::where('status', 1)->orderBy('sort')->get();

        if ($slots->isEmpty()) {
            return null;
        }

        $totalWeight = $slots->sum('weight');
        if ($totalWeight <= 0) {
            return $slots->first();
        }

        $rand = mt_rand(1, $totalWeight);
        $cumulative = 0;

        foreach ($slots as $slot) {
            $cumulative += $slot->weight;
            if ($rand <= $cumulative) {
                return $slot;
            }
        }

        return $slots->last();
    }

    /**
     * 获取三连随机积分
     */
    public function getThreeMatchPoints(): int
    {
        if ($this->three_match_min >= $this->three_match_max) {
            return $this->three_match_min;
        }

        return mt_rand($this->three_match_min, $this->three_match_max);
    }
}
