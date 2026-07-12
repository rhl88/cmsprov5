<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetLevel;
use App\Apps\CmsproPetgarden\Models\PetSetting;
use Carbon\Carbon;

/**
 * 宠物状态服务
 * 封装宠物状态相关的核心逻辑，包括饥饿/心情消耗计算、等级判定、玩耍行为等
 * 参考旧版 PetStatusManager 的核心逻辑重构
 */
class PetStatusService
{
    /**
     * 默认消耗速率（每小时）
     */
    private const DEFAULT_HUNGER_RATE = 10;

    private const DEFAULT_HAPPINESS_RATE = 10;

    /**
     * 玩耍增加心情值
     */
    private const PLAY_HAPPINESS_GAIN = 20;

    /**
     * 计算饥饿度消耗
     * 参考旧版 processStatusConsumption 中的饥饿消耗逻辑
     *
     * @param int $currentHunger 当前饥饿度
     * @param int $hoursElapsed 经过的小时数
     * @param bool $isResting 是否处于休息状态（休息时消耗减半）
     * @return int 消耗后的饥饿度（最低0）
     */
    public function calculateHunger(int $currentHunger, int $hoursElapsed, bool $isResting = false): int
    {
        $rate = $this->getConsumptionRate('hunger');
        if ($isResting) {
            $rate = (int) ceil($rate / 2);
        }

        $consumption = (int) floor($hoursElapsed * $rate);

        return max(0, $currentHunger - $consumption);
    }

    /**
     * 计算心情消耗
     * 参考旧版 processStatusConsumption 中的心情消耗逻辑
     *
     * @param int $currentHappiness 当前心情值
     * @param int $hoursElapsed 经过的小时数
     * @param bool $isResting 是否处于休息状态（休息时消耗减半）
     * @return int 消耗后的心情值（最低0）
     */
    public function calculateHappiness(int $currentHappiness, int $hoursElapsed, bool $isResting = false): int
    {
        $rate = $this->getConsumptionRate('mood');
        if ($isResting) {
            $rate = (int) ceil($rate / 2);
        }

        $consumption = (int) floor($hoursElapsed * $rate);

        return max(0, $currentHappiness - $consumption);
    }

    /**
     * 获取饥饿状态描述
     * 参考旧版 getPetStatus 中的饥饿判断逻辑（>=70吃撑，<=30饥饿）
     *
     * @param int $hunger 饥饿度
     * @return string full(>=80)/satisfied(>=50)/normal(<50)
     */
    public function getHungerStatus(int $hunger): string
    {
        if ($hunger >= 80) {
            return 'full';
        }
        if ($hunger >= 50) {
            return 'satisfied';
        }

        return 'normal';
    }

    /**
     * 获取心情状态描述
     * 参考旧版 getPetStatus 中的心情判断逻辑（>=70开心，<=30沮丧）
     *
     * @param int $happiness 心情值
     * @return string happy(>=60)/normal(<60)
     */
    public function getHappinessStatus(int $happiness): string
    {
        if ($happiness >= 60) {
            return 'happy';
        }

        return 'normal';
    }

    /**
     * 根据经验值获取对应等级
     * 参考旧版 getLevelByExperience，从 pet_levels 表按等级倒序查找
     *
     * @param int $experience 经验值
     * @return int 对应等级，默认返回1
     */
    public function getLevelByExperience(int $experience): int
    {
        $levels = PetLevel::orderByDesc('level')->get();

        foreach ($levels as $level) {
            if ($experience >= $level->min_exp) {
                return $level->level;
            }
        }

        return 1;
    }

    /**
     * 计算经验值详细信息
     * 参考旧版 calculateExpInfo，包含当前等级经验、下一等级经验、进度百分比
     *
     * @param int $experience 当前经验值
     * @return array{level: int, current_level_exp: int, next_level_exp: int, progress: float}
     */
    public function calculateExpInfo(int $experience): array
    {
        $currentLevel = $this->getLevelByExperience($experience);
        $levelConfig = PetLevel::where('level', $currentLevel)->first();
        $nextLevelConfig = PetLevel::where('level', $currentLevel + 1)->first();

        $currentLevelExp = $levelConfig ? $levelConfig->min_exp : 0;
        $nextLevelExp = $nextLevelConfig ? $nextLevelConfig->min_exp : ($levelConfig ? $levelConfig->max_exp : 100);

        // 计算进度百分比
        if ($nextLevelConfig) {
            $rangeExp = $nextLevelExp - $currentLevelExp;
            $progress = $rangeExp > 0
                ? round(($experience - $currentLevelExp) / $rangeExp * 100, 2)
                : 100;
        } else {
            // 已达最高等级
            $progress = 100;
        }

        return [
            'level' => $currentLevel,
            'current_level_exp' => $currentLevelExp,
            'next_level_exp' => $nextLevelExp,
            'progress' => min(100, max(0, $progress)),
        ];
    }

    /**
     * 处理玩耍行为
     * 参考旧版 processPlayAction，玩耍增加心情（+20，上限100）
     *
     * @param Pet $pet 宠物实例
     * @return Pet 更新后的宠物实例
     */
    public function processPlayAction(Pet $pet): Pet
    {
        $pet->happiness = min(100, $pet->happiness + self::PLAY_HAPPINESS_GAIN);
        $pet->save();

        return $pet;
    }

    /**
     * 综合更新宠物状态
     * 参考旧版 processStatusConsumption，计算时间差→消耗饥饿/心情→检查等级→保存
     *
     * @param Pet $pet 宠物实例
     * @return Pet 更新后的宠物实例
     */
    public function updatePetStatus(Pet $pet): Pet
    {
        $lastUpdated = $pet->update_time ? Carbon::parse($pet->update_time) : now();
        $hoursElapsed = max(0, $lastUpdated->diffInSeconds(now()) / 3600);

        // 判断是否休息状态
        $isResting = $this->isRestTime(now()->format('H:i'));

        // 计算消耗
        $pet->hunger = $this->calculateHunger($pet->hunger, (int) floor($hoursElapsed), $isResting);
        $pet->happiness = $this->calculateHappiness($pet->happiness, (int) floor($hoursElapsed), $isResting);

        // 检查等级变化
        $newLevel = $this->getLevelByExperience($pet->experience);
        if ($newLevel !== $pet->level) {
            $pet->level = $newLevel;
        }

        $pet->save();

        return $pet;
    }

    /**
     * 从数据库获取消耗速率配置
     * 参考旧版 getConsumptionRate
     *
     * @param string $type 配置类型：hunger 或 mood
     * @return int 每小时消耗速率
     */
    private function getConsumptionRate(string $type): int
    {
        $defaultRates = [
            'hunger' => self::DEFAULT_HUNGER_RATE,
            'mood' => self::DEFAULT_HAPPINESS_RATE,
        ];

        $fieldNames = [
            'hunger' => 'hunger_consumption_per_hour',
            'mood' => 'mood_consumption_per_hour',
        ];

        if (!isset($defaultRates[$type])) {
            return self::DEFAULT_HUNGER_RATE;
        }

        $setting = PetSetting::where('setting_type', $type)->first();

        if ($setting) {
            $value = $setting->setting_value;
            if (isset($value[$fieldNames[$type]])) {
                return (int) $value[$fieldNames[$type]];
            }
        }

        return $defaultRates[$type];
    }

    /**
     * 检查当前时间是否在休息时间段内
     * 参考旧版 isRestTime
     *
     * @param string $currentTime 当前时间，格式为 'HH:MM'
     * @return bool 是否在休息时间段内
     */
    private function isRestTime(string $currentTime): bool
    {
        $setting = PetSetting::where('setting_type', 'rest')->first();

        if (!$setting) {
            return false;
        }

        $restSettings = $setting->setting_value;
        if (!isset($restSettings['time_periods']) || !is_array($restSettings['time_periods'])) {
            return false;
        }

        $currentMinutes = $this->timeToMinutes($currentTime);

        foreach ($restSettings['time_periods'] as $period) {
            $startMinutes = $this->timeToMinutes($period['start_time']);
            $endMinutes = $this->timeToMinutes($period['end_time']);

            if ($startMinutes <= $endMinutes) {
                // 同日内的时间段
                if ($currentMinutes >= $startMinutes && $currentMinutes <= $endMinutes) {
                    return true;
                }
            } else {
                // 跨天的时间段
                if ($currentMinutes >= $startMinutes || $currentMinutes <= $endMinutes) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * 将时间字符串转换为分钟数
     *
     * @param string $time 时间字符串，格式为 'HH:MM'
     * @return int 分钟数
     */
    private function timeToMinutes(string $time): int
    {
        $parts = explode(':', $time);

        return (int) $parts[0] * 60 + (int) ($parts[1] ?? 0);
    }
}
