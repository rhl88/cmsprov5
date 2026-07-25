<?php

namespace App\Apps\CmsproRabbitmath\Services;

use App\Apps\CmsproRabbitmath\Enums\UnlockType;
use App\Apps\CmsproRabbitmath\Models\DailyStat;
use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\FeedingRecord;
use App\Apps\CmsproRabbitmath\Models\StageRecord;
use App\Apps\CmsproRabbitmath\Models\Unlock;
use App\Models\ConfigItem;

class RabbitService
{
    /**
     * 阶段体重相对偏移量（相对 initial_weight）
     * 设计文档 3.2 节：幼兔期每阶段+200g、青年期+100g、成年期+50g
     * 总偏移 2100g = 1200(幼兔) + 600(青年) + 300(成年)
     */
    private const STAGE_WEIGHT_OFFSETS = [
        1 => 200, 2 => 400, 3 => 600, 4 => 800, 5 => 1000, 6 => 1200,
        7 => 1300, 8 => 1400, 9 => 1500, 10 => 1600, 11 => 1700, 12 => 1800,
        13 => 1850, 14 => 1900, 15 => 1950, 16 => 2000, 17 => 2050, 18 => 2100,
    ];

    /**
     * 喂食兔子
     */
    public function feed(GameUser $gameUser, string $foodType): array
    {
        // 检查食物库存
        if ($foodType === 'carrot' && $gameUser->food_carrot <= 0) {
            return ['error' => '没有胡萝卜了，先去闯关获取吧！'];
        }
        if ($foodType === 'milk' && $gameUser->food_milk <= 0) {
            return ['error' => '没有牛奶了，先去闯关获取吧！'];
        }

        // 扣除食物
        if ($foodType === 'carrot') {
            $gameUser->food_carrot -= 1;
        } else {
            $gameUser->food_milk -= 1;
        }

        // 子系统B：喂食恢复饱腹度
        $hungerGain = (int) $this->getConfig('feed_hunger_gain', 30);
        $gameUser->hunger = min(100, $gameUser->hunger + $hungerGain);

        // 计算增重
        $weightBefore = $gameUser->current_weight;
        $maxWeight = $this->getMaxWeight();

        if ($gameUser->current_weight >= $maxWeight) {
            // 体重已封顶，不增重但记录喂食
            $weightAfter = $gameUser->current_weight;
        } else {
            $weightGain = $this->calculateWeightGain($gameUser);
            $weightAfter = min($gameUser->current_weight + $weightGain, $maxWeight);
            $gameUser->current_weight = $weightAfter;
        }

        // 记录喂食
        FeedingRecord::create([
            'user_id' => $gameUser->user_id,
            'food_type' => $foodType,
            'weight_before' => $weightBefore,
            'weight_after' => $weightAfter,
            'stage' => $gameUser->current_stage,
        ]);

        // v2.2.1：检查今日喂食目标达成（软目标机制）
        $todayFeedsDone = FeedingRecord::where('user_id', $gameUser->user_id)
            ->whereDate('create_time', today())
            ->count();
        $feedingTarget = (int) $this->getConfig('daily_feeding_target', 10);
        if ($todayFeedsDone >= $feedingTarget && !$this->isDailyTargetAchieved($gameUser->user_id)) {
            $this->markDailyTargetAchieved($gameUser->user_id);
        }

        // 检查阶段完成
        $stageCompleted = $this->checkStageCompletion($gameUser);

        $gameUser->save();

        // 计算阶段进度
        $stageWeightTargets = $this->getStageWeightTargets();
        $initialWeight = $this->getInitialWeight();
        $targetWeight = $stageWeightTargets[$gameUser->current_stage] ?? ($initialWeight + GameUser::TOTAL_WEIGHT_GAIN);
        $previousStageWeight = $gameUser->current_stage > 1
            ? $stageWeightTargets[$gameUser->current_stage - 1]
            : $initialWeight;
        $progressBase = $gameUser->current_weight - $previousStageWeight;
        $progressTarget = $targetWeight - $previousStageWeight;
        $weightProgress = $progressTarget > 0 ? round($progressBase / $progressTarget * 100, 1) : 0;
        $roundsProgress = round($gameUser->stage_pass_rounds / GameUser::STAGE_PASS_ROUNDS_REQUIRED * 100, 1);
        $stageProgress = min($weightProgress, $roundsProgress);

        return [
            'food_type' => $foodType,
            'weight_before' => $weightBefore,
            'weight_after' => $weightAfter,
            'weight_gain' => $weightAfter - $weightBefore,
            'current_weight' => $gameUser->current_weight,
            'stage_completed' => $stageCompleted,
            'food_carrot' => $gameUser->food_carrot,
            'food_milk' => $gameUser->food_milk,
            'stage_progress' => $stageProgress,
            'stage_pass_rounds' => $gameUser->stage_pass_rounds,
            'stage_target_weight' => $targetWeight,
            // 子系统B：饱腹度
            'hunger' => $gameUser->hunger,
        ];
    }

    /**
     * 计算增重克数
     * 超时阶段：增重速率降为正常的一半
     */
    private function calculateWeightGain(GameUser $gameUser): int
    {
        $stage = $gameUser->current_stage;
        $isOverdue = $gameUser->isStageOverdue();

        if ($stage <= 6) {
            // 幼兔期：每1份食物 +2g（超时 +1g）
            return $isOverdue ? 1 : 2;
        }

        if ($stage <= 12) {
            // 青年期：每1份食物 +1g（超时 +0g，即不增重需等待下一轮补回）
            // 超时降级：每2份+1g
            if ($isOverdue) {
                $stageFeeds = FeedingRecord::where('user_id', $gameUser->user_id)
                    ->where('stage', $stage)
                    ->count();
                return ($stageFeeds + 1) % 2 === 0 ? 1 : 0;
            }
            return 1;
        }

        // 成年定型期：每2份食物 +1g（基于当前阶段内的累计喂食次数）
        $stageFeeds = FeedingRecord::where('user_id', $gameUser->user_id)
            ->where('stage', $stage)
            ->count();

        // 成年期超时：每4份+1g
        if ($isOverdue) {
            return ($stageFeeds + 1) % 4 === 0 ? 1 : 0;
        }

        // 正常：已喂食次数（含本次）为偶数时+1g，奇数时+0g
        return ($stageFeeds + 1) % 2 === 0 ? 1 : 0;
    }

    /**
     * 检查阶段完成
     * 条件：体重达标 AND 累计达标轮次 >= 100
     */
    private function checkStageCompletion(GameUser $gameUser): ?array
    {
        $stageWeightTargets = $this->getStageWeightTargets();
        $targetWeight = $stageWeightTargets[$gameUser->current_stage] ?? null;
        $isOverdue = $gameUser->isStageOverdue();

        // 阶段完成条件：体重达标 + 累计达标轮次达到要求
        $weightMet = $targetWeight && $gameUser->current_weight >= $targetWeight;
        $roundsMet = $gameUser->stage_pass_rounds >= GameUser::STAGE_PASS_ROUNDS_REQUIRED;

        if ($weightMet && $roundsMet) {
            $completedStage = $gameUser->current_stage;

            // 更新阶段记录
            $stageRecord = StageRecord::where('user_id', $gameUser->user_id)
                ->where('stage', $completedStage)
                ->where('is_completed', 0)
                ->first();

            if ($stageRecord) {
                $stageRecord->update([
                    'end_weight' => $gameUser->current_weight,
                    'pass_rounds' => $gameUser->stage_pass_rounds,
                    'is_completed' => 1,
                    'completed_at' => now()->format('Y-m-d H:i:s'),
                ]);
            }

            // 进入下一阶段（如果不是最终阶段）
            if ($gameUser->current_stage < 18) {
                $gameUser->current_stage += 1;
                $gameUser->stage_pass_rounds = 0;
                $gameUser->stage_started_at = now()->format('Y-m-d H:i:s');
                $gameUser->current_bank_level = GameUser::getBankLevelForStage($gameUser->current_stage);

                // 题库升级时重置时限
                $previousBankLevel = GameUser::getBankLevelForStage($completedStage);
                if ($gameUser->current_bank_level > $previousBankLevel) {
                    $gameUser->current_time_limit = (int) $this->getConfig('initial_time_limit', 10);
                    $gameUser->consecutive_pass_rounds = 0;
                }

                // 创建新阶段记录
                StageRecord::create([
                    'user_id' => $gameUser->user_id,
                    'stage' => $gameUser->current_stage,
                    'start_weight' => $gameUser->current_weight,
                    'pass_rounds' => 0,
                    'is_completed' => 0,
                ]);

                // 解锁阶段奖励（超时完成延迟解锁装饰）
                $this->unlockStageRewards($gameUser, $completedStage, $isOverdue);

                return [
                    'completed_stage' => $completedStage,
                    'new_stage' => $gameUser->current_stage,
                    'new_stage_name' => GameUser::$stageNames[$gameUser->current_stage],
                    'is_overdue' => $isOverdue,
                    'message' => $isOverdue
                        ? "兔子成长了！现在是" . GameUser::$stageNames[$gameUser->current_stage] . "！（超时完成，装饰稍后解锁）"
                        : "兔子成长了！现在是" . GameUser::$stageNames[$gameUser->current_stage] . "！",
                ];
            }

            // 完成最终阶段（18）
            $this->unlockStageRewards($gameUser, 18, $isOverdue);
            return [
                'completed_stage' => 18,
                'new_stage' => 18,
                'is_overdue' => $isOverdue,
                'message' => '兔子已经完全成年了！继续挑战更快的答题速度吧！',
                'is_final' => true,
            ];
        }

        return null;
    }

    /**
     * 解锁阶段奖励
     * 超时完成时延迟解锁装饰奖励
     */
    private function unlockStageRewards(GameUser $gameUser, int $completedStage, bool $isOverdue = false): void
    {
        // 每完成一个阶段：解锁全新形象（不论是否超时）
        Unlock::create([
            'user_id' => $gameUser->user_id,
            'unlock_type' => UnlockType::RABBIT_SKIN->value,
            'unlock_key' => 'stage_' . $completedStage,
            'unlock_name' => GameUser::$stageNames[$completedStage] . '形象',
        ]);

        // 装饰奖励：超时完成时不立即解锁（延迟到后续达标后自动解锁）
        if (!$isOverdue) {
            Unlock::create([
                'user_id' => $gameUser->user_id,
                'unlock_type' => UnlockType::DECORATION->value,
                'unlock_key' => 'decoration_stage_' . $completedStage,
                'unlock_name' => '阶段' . $completedStage . '装饰',
            ]);
        }

        // 特殊里程碑（不论是否超时都解锁）
        if ($completedStage === 6) {
            Unlock::create([
                'user_id' => $gameUser->user_id,
                'unlock_type' => UnlockType::CARD->value,
                'unlock_key' => 'growth_card_1',
                'unlock_name' => '幼兔期成长纪念卡',
            ]);
        }
        if ($completedStage === 12) {
            Unlock::create([
                'user_id' => $gameUser->user_id,
                'unlock_type' => UnlockType::SCENE->value,
                'unlock_key' => 'outdoor_courtyard',
                'unlock_name' => '户外庭院场景',
            ]);
        }
        if ($completedStage === 18) {
            Unlock::create([
                'user_id' => $gameUser->user_id,
                'unlock_type' => UnlockType::CARD->value,
                'unlock_key' => 'ultimate_album',
                'unlock_name' => '终极纪念相册',
            ]);
        }
    }

    /**
     * 阶段体重目标
     * 动态计算：基础 initial_weight + 各阶段相对偏移量
     */
    private function getStageWeightTargets(): array
    {
        $initialWeight = $this->getInitialWeight();
        $targets = [];
        foreach (self::STAGE_WEIGHT_OFFSETS as $stage => $offset) {
            $targets[$stage] = $initialWeight + $offset;
        }
        return $targets;
    }

    /**
     * 获取兔子状态信息
     * 访问时触发懒计算衰减
     */
    public function getRabbitInfo(GameUser $gameUser): array
    {
        // 子系统B：懒计算状态衰减
        $this->applyDecay($gameUser);

        $stageWeightTargets = $this->getStageWeightTargets();
        $initialWeight = $this->getInitialWeight();
        $maxWeight = $this->getMaxWeight();
        $targetWeight = $stageWeightTargets[$gameUser->current_stage] ?? $maxWeight;
        $previousStageWeight = $gameUser->current_stage > 1
            ? $stageWeightTargets[$gameUser->current_stage - 1]
            : $initialWeight;

        $progressBase = $gameUser->current_weight - $previousStageWeight;
        $progressTarget = $targetWeight - $previousStageWeight;
        $weightProgress = $progressTarget > 0 ? round($progressBase / $progressTarget * 100, 1) : 0;
        $roundsProgress = round($gameUser->stage_pass_rounds / GameUser::STAGE_PASS_ROUNDS_REQUIRED * 100, 1);

        // 今日 daily_stats 记录（用于 rounds_passed 等字段）
        $todayStat = DailyStat::where('user_id', $gameUser->user_id)
            ->where('stat_date', today()->format('Y-m-d'))
            ->first();

        // 子系统A：每日喂食目标与进度
        $feedingTarget = (int) $this->getConfig('daily_feeding_target', 10);
        $fragmentsPerFood = (int) $this->getConfig('fragments_per_food', 5);
        $standardRounds = $feedingTarget * $fragmentsPerFood;
        $todayFeedsDone = 0; // 今日已喂食次数（通过喂食记录统计）
        $todayFeedsDone = FeedingRecord::where('user_id', $gameUser->user_id)
            ->whereDate('create_time', today())
            ->count();

        // 子系统B：状态阈值用于前端可视化
        $moodSadThreshold = (int) $this->getConfig('mood_sad_threshold', 30);
        $cleanDirtyThreshold = (int) $this->getConfig('cleanliness_dirty_threshold', 30);
        $fatigueBlockThreshold = (int) $this->getConfig('fatigue_block_threshold', 100);

        // v2.2.1：每日喂食目标软目标机制
        $targetAchieved = $this->isDailyTargetAchieved($gameUser->user_id);
        $fragmentMultiplier = $targetAchieved
            ? (int) $this->getConfig('target_bonus_fragment_multiplier', 2)
            : 1;

        return [
            'stage' => $gameUser->current_stage,
            'stage_name' => $gameUser->getStageName(),
            'weight' => $gameUser->current_weight,
            'max_weight' => $maxWeight,
            'stage_target_weight' => $targetWeight,
            'stage_progress' => min($weightProgress, $roundsProgress),
            'weight_progress' => $weightProgress,
            'rounds_progress' => $roundsProgress,
            'stage_pass_rounds' => $gameUser->stage_pass_rounds,
            'stage_pass_target' => GameUser::STAGE_PASS_ROUNDS_REQUIRED,
            'is_overdue' => $gameUser->isStageOverdue(),
            'overdue_days' => $gameUser->getStageOverdueDays(),
            'food_carrot' => $gameUser->food_carrot,
            'food_milk' => $gameUser->food_milk,
            // 子系统A：碎片数量
            'food_carrot_fragments' => $gameUser->food_carrot_fragments,
            'food_milk_fragments' => $gameUser->food_milk_fragments,
            'fragments_per_food' => $fragmentsPerFood,
            'is_weight_capped' => $gameUser->current_weight >= $maxWeight,
            'image_url' => '/apps/cmspro.rabbitmath/rabbit/stage' . $gameUser->current_stage . '.png',
            // 子系统A：每日喂食目标
            'daily_feeding_target' => $feedingTarget,
            'today_feeds_done' => $todayFeedsDone,
            'standard_rounds' => $standardRounds,
            'today_rounds_passed' => $todayStat ? (int) $todayStat->rounds_passed : 0,
            // v2.2.1：每日喂食目标软目标机制
            'target_achieved' => $targetAchieved,
            'fragment_multiplier' => $fragmentMultiplier,
            // 子系统B：4状态
            'hunger' => $gameUser->hunger,
            'mood' => $gameUser->mood,
            'cleanliness' => $gameUser->cleanliness,
            'fatigue' => $gameUser->fatigue,
            'mood_sad_threshold' => $moodSadThreshold,
            'cleanliness_dirty_threshold' => $cleanDirtyThreshold,
            'fatigue_block_threshold' => $fatigueBlockThreshold,
            // 签到状态
            'is_checked_today' => (int) $gameUser->is_checked_today,
            'consecutive_check_days' => $gameUser->consecutive_check_days,
        ];
    }

    /**
     * 获取初始体重配置（默认 200g）
     */
    private function getInitialWeight(): int
    {
        return (int) rabbitmath_config('initial_weight', 200);
    }

    /**
     * 获取体重上限 = initial_weight + 2100
     * 与 initial_weight 联动，由 SettingsController 保存时自动写入 max_weight 配置
     */
    private function getMaxWeight(): int
    {
        return $this->getInitialWeight() + GameUser::TOTAL_WEIGHT_GAIN;
    }

    /**
     * 子系统B：状态衰减懒计算
     * 触发时机：访问 /rabbit/info 或 /progress 时
     * 计算上次访问到当前的时间差，按每小时衰减率扣减状态
     *
     * 注意：Carbon 3.x 中 $a->diffInHours($b) 返回 $b-$a 的带符号差值，
     * 计算"过去到现在的时长"应使用 $lastActive->diffInHours(now())
     */
    public function applyDecay(GameUser $gameUser): void
    {
        if (!$gameUser->last_active_at) {
            // 首次访问：初始化时间，不衰减
            $gameUser->last_active_at = now();
            $gameUser->save();
            return;
        }

        // 计算 last_active_at 到 now() 的小时差（向下取整，未满1小时不衰减）
        $hoursElapsed = (int) floor($gameUser->last_active_at->diffInHours(now()));
        if ($hoursElapsed < 1) {
            return;
        }

        $hungerDecay = (int) $this->getConfig('decay_rate_hunger', 5);
        $moodDecay = (int) $this->getConfig('decay_rate_mood', 3);
        $cleanDecay = (int) $this->getConfig('decay_rate_cleanliness', 2);
        $fatigueRecover = (int) $this->getConfig('decay_rate_fatigue', 10);

        // 状态联动：清洁度低于阈值时，心情值衰减速率 ×2
        $dirtyThreshold = (int) $this->getConfig('cleanliness_dirty_threshold', 30);
        if ($gameUser->cleanliness < $dirtyThreshold) {
            $moodDecay *= 2;
        }

        $gameUser->hunger = max(0, $gameUser->hunger - $hoursElapsed * $hungerDecay);
        $gameUser->mood = max(0, $gameUser->mood - $hoursElapsed * $moodDecay);
        $gameUser->cleanliness = max(0, $gameUser->cleanliness - $hoursElapsed * $cleanDecay);
        $gameUser->fatigue = max(0, $gameUser->fatigue - $hoursElapsed * $fatigueRecover);

        $gameUser->last_active_at = now();
        $gameUser->save();
    }

    /**
     * 子系统A：显式签到
     * 每日1次，基础奖励为碎片（小概率出食物），里程碑日额外奖励
     */
    public function checkin(GameUser $gameUser): array
    {
        // 懒计算衰减（签到时也触发）
        $this->applyDecay($gameUser);

        if ((int) $gameUser->is_checked_today === 1) {
            return ['error' => '今日已签到，明天再来吧！'];
        }

        // 标记已签到
        $gameUser->is_checked_today = 1;

        // 更新连续签到天数
        $lastDate = $gameUser->last_active_date ? $gameUser->last_active_date->format('Y-m-d') : null;
        $yesterday = now()->subDay()->format('Y-m-d');
        if ($lastDate === $yesterday) {
            $gameUser->consecutive_check_days += 1;
        } else {
            $gameUser->consecutive_check_days = 1;
        }
        $gameUser->last_active_date = today()->format('Y-m-d');

        // 基础奖励：碎片为主，小概率出食物
        // 心情低于sad阈值时，碎片产出受 mood_low_fragment_penalty 惩罚（可能为 'none'）
        $foodDropRate = (int) $this->getConfig('checkin_food_drop_rate', 5);
        $rollFood = mt_rand(1, 100) <= $foodDropRate;
        $baseReward = $rollFood
            ? $this->awardRandomFood($gameUser)
            : $this->awardRandomFragment($gameUser);

        // 里程碑奖励检查
        $milestoneReward = $this->checkCheckinMilestone($gameUser);

        $gameUser->save();

        return [
            'is_checked' => true,
            'base_reward_type' => $baseReward,
            'is_food_reward' => $rollFood,
            'consecutive_check_days' => $gameUser->consecutive_check_days,
            'milestone' => $milestoneReward,
            'food_carrot' => $gameUser->food_carrot,
            'food_milk' => $gameUser->food_milk,
            'food_carrot_fragments' => $gameUser->food_carrot_fragments,
            'food_milk_fragments' => $gameUser->food_milk_fragments,
        ];
    }

    /**
     * 检查签到里程碑奖励（7/30/60/100天）
     * 每个梯度仅首次触发，不重复发放
     */
    private function checkCheckinMilestone(GameUser $gameUser): ?array
    {
        $days = $gameUser->consecutive_check_days;
        $milestones = [7, 30, 60, 100];

        if (!in_array($days, $milestones, true)) {
            return null;
        }

        // 检查是否已发放过该里程碑
        $unlockKey = 'checkin_milestone_' . $days;
        $existing = Unlock::where('user_id', $gameUser->user_id)
            ->where('unlock_key', $unlockKey)
            ->exists();
        if ($existing) {
            return null;
        }

        // 发放碎片和食物奖励
        $fragmentsConfigKey = 'ck' . $days . 'd_frag';
        $foodConfigKey = 'ck' . $days . 'd_food';
        $fragmentCount = (int) $this->getConfig($fragmentsConfigKey, 0);
        $foodCount = (int) $this->getConfig($foodConfigKey, 0);

        // 发放碎片（随机类型）
        for ($i = 0; $i < $fragmentCount; $i++) {
            $this->awardRandomFragment($gameUser, true);
        }

        // 发放食物（随机类型）
        for ($i = 0; $i < $foodCount; $i++) {
            $this->awardRandomFood($gameUser);
        }

        // 解锁里程碑动画（复用animConfig）
        $animationMap = [
            7 => 'cheer',
            30 => 'showoff',
            60 => 'dance',
            100 => 'rainbow',
        ];
        $animationKey = $animationMap[$days] ?? 'cheer';

        Unlock::create([
            'user_id' => $gameUser->user_id,
            'unlock_type' => UnlockType::ACTION->value,
            'unlock_key' => $unlockKey,
            'unlock_name' => '连续签到' . $days . '天专属动画',
        ]);

        return [
            'days' => $days,
            'fragments' => $fragmentCount,
            'food' => $foodCount,
            'animation' => $animationKey,
            'message' => "连续签到{$days}天！获得{$fragmentCount}个碎片+{$foodCount}份食物+限定动画！",
        ];
    }

    /**
     * 标记今日喂食目标已达成（v2.2.1 新增）
     * 注意：DailyStat 模型 $fillable 未包含 target_achieved/target_achieved_at 字段，
     * 同时 stat_date 被 cast 为 date 导致存储格式为 'Y-m-d H:i:s'，
     * 故使用 whereDate + 属性赋值方式绕过 mass assignment 与格式不一致问题。
     */
    private function markDailyTargetAchieved(int $userId): void
    {
        $today = today()->format('Y-m-d');
        $now = now()->format('Y-m-d H:i:s');

        $stat = DailyStat::where('user_id', $userId)
            ->whereDate('stat_date', $today)
            ->first();

        if (!$stat) {
            $stat = new DailyStat();
            $stat->user_id = $userId;
            $stat->stat_date = $today;
        }

        $stat->target_achieved = 1;
        $stat->target_achieved_at = $now;
        $stat->save();
    }

    /**
     * 检查今日喂食目标是否已达成（v2.2.1 新增）
     */
    public function isDailyTargetAchieved(int $userId): bool
    {
        return DailyStat::where('user_id', $userId)
            ->whereDate('stat_date', today())
            ->where('target_achieved', 1)
            ->exists();
    }

    /**
     * 随机发放一个碎片（胡萝卜或牛奶）
     * @param bool $force 强制发放（忽略心情惩罚，用于签到里程碑）
     * @return string 碎片类型 'carrot' 或 'milk'
     */
    private function awardRandomFragment(GameUser $gameUser, bool $force = false): string
    {
        if (!$force) {
            $moodThreshold = (int) $this->getConfig('mood_sad_threshold', 30);
            $penaltyRatio = (float) $this->getConfig('mood_low_fragment_penalty', 0.5);
            if ($gameUser->mood < $moodThreshold && mt_rand() / mt_getrandmax() > $penaltyRatio) {
                return 'none';
            }
        }

        $fragmentType = random_int(0, 1) === 1 ? 'carrot' : 'milk';
        if ($fragmentType === 'carrot') {
            $gameUser->food_carrot_fragments += 1;
        } else {
            $gameUser->food_milk_fragments += 1;
        }
        return $fragmentType;
    }

    /**
     * 随机发放一份食物
     */
    private function awardRandomFood(GameUser $gameUser): string
    {
        $foodType = random_int(0, 1) === 1 ? 'carrot' : 'milk';
        if ($foodType === 'carrot') {
            $gameUser->food_carrot += 1;
        } else {
            $gameUser->food_milk += 1;
        }
        return $foodType;
    }

    /**
     * 子系统A：碎片合成食物
     * N个同类碎片合成1份食物（N由 fragments_per_food 配置）
     */
    public function compose(GameUser $gameUser, string $foodType): array
    {
        $fragmentsPerFood = (int) $this->getConfig('fragments_per_food', 5);

        if ($foodType === 'carrot') {
            if ($gameUser->food_carrot_fragments < $fragmentsPerFood) {
                $need = $fragmentsPerFood - $gameUser->food_carrot_fragments;
                return ['error' => "胡萝卜碎片不足，还差{$need}个"];
            }
            $gameUser->food_carrot_fragments -= $fragmentsPerFood;
            $gameUser->food_carrot += 1;
        } elseif ($foodType === 'milk') {
            if ($gameUser->food_milk_fragments < $fragmentsPerFood) {
                $need = $fragmentsPerFood - $gameUser->food_milk_fragments;
                return ['error' => "牛奶碎片不足，还差{$need}个"];
            }
            $gameUser->food_milk_fragments -= $fragmentsPerFood;
            $gameUser->food_milk += 1;
        } else {
            return ['error' => '无效的食物类型'];
        }

        $gameUser->save();

        return [
            'food_type' => $foodType,
            'fragments_used' => $fragmentsPerFood,
            'food_carrot_fragments' => $gameUser->food_carrot_fragments,
            'food_milk_fragments' => $gameUser->food_milk_fragments,
            'food_carrot' => $gameUser->food_carrot,
            'food_milk' => $gameUser->food_milk,
            'message' => '合成成功！获得1份' . ($foodType === 'carrot' ? '胡萝卜' : '牛奶'),
        ];
    }

    /**
     * 子系统B：摸头互动（单击头部）
     */
    public function pet(GameUser $gameUser): array
    {
        $this->applyDecay($gameUser);

        $cooldown = (int) $this->getConfig('interact_pet_cooldown', 5);
        $moodGain = (int) $this->getConfig('interact_pet_mood_gain', 15);

        $gameUser->mood = min(100, $gameUser->mood + $moodGain);
        $gameUser->save();

        return [
            'action' => 'pet',
            'mood_gain' => $moodGain,
            'mood' => $gameUser->mood,
            'cooldown' => $cooldown,
            'message' => '兔子被摸头很开心！',
        ];
    }

    /**
     * 子系统B：抱抱互动（单击身体）
     */
    public function hug(GameUser $gameUser): array
    {
        $this->applyDecay($gameUser);

        $cooldown = (int) $this->getConfig('interact_hug_cooldown', 10);
        $moodGain = (int) $this->getConfig('interact_hug_mood_gain', 20);
        $fatigueReduce = (int) $this->getConfig('interact_hug_fatigue_reduce', 10);

        $gameUser->mood = min(100, $gameUser->mood + $moodGain);
        $gameUser->fatigue = max(0, $gameUser->fatigue - $fatigueReduce);
        $gameUser->save();

        return [
            'action' => 'hug',
            'mood_gain' => $moodGain,
            'fatigue_reduce' => $fatigueReduce,
            'mood' => $gameUser->mood,
            'fatigue' => $gameUser->fatigue,
            'cooldown' => $cooldown,
            'message' => '兔子被抱着很安心！',
        ];
    }

    /**
     * 子系统B：洗澡互动
     */
    public function bath(GameUser $gameUser): array
    {
        $this->applyDecay($gameUser);

        $cooldown = (int) $this->getConfig('interact_bath_cooldown', 30);
        $cleanlinessGain = (int) $this->getConfig('interact_bath_clean_gain', 50);

        $gameUser->cleanliness = min(100, $gameUser->cleanliness + $cleanlinessGain);
        $gameUser->save();

        return [
            'action' => 'bath',
            'cleanliness_gain' => $cleanlinessGain,
            'cleanliness' => $gameUser->cleanliness,
            'cooldown' => $cooldown,
            'message' => '兔子洗得干干净净！',
        ];
    }

    /**
     * 子系统B：亲吻互动（双击头部）
     */
    public function kiss(GameUser $gameUser): array
    {
        $this->applyDecay($gameUser);

        $cooldown = (int) $this->getConfig('interact_kiss_cooldown', 15);
        $moodGain = (int) $this->getConfig('interact_kiss_mood_gain', 25);

        $gameUser->mood = min(100, $gameUser->mood + $moodGain);
        $gameUser->save();

        return [
            'action' => 'kiss',
            'mood_gain' => $moodGain,
            'mood' => $gameUser->mood,
            'cooldown' => $cooldown,
            'message' => '兔子被亲吻后超开心！',
        ];
    }

    /**
     * 子系统B：抚摸互动（长按任意位置，无冷却）
     */
    public function stroke(GameUser $gameUser): array
    {
        $moodGain = (int) $this->getConfig('interact_stroke_mood_gain', 5);

        $gameUser->mood = min(100, $gameUser->mood + $moodGain);
        $gameUser->save();

        return [
            'action' => 'stroke',
            'mood_gain' => $moodGain,
            'mood' => $gameUser->mood,
            'cooldown' => 0,
            'message' => '兔子舒服地眯起了眼睛',
        ];
    }

    /**
     * 子系统B：举高高互动（多点触控，头+身体同时）
     */
    public function lift(GameUser $gameUser): array
    {
        $this->applyDecay($gameUser);

        $cooldown = (int) $this->getConfig('interact_lift_cooldown', 60);
        $moodGain = (int) $this->getConfig('interact_lift_mood_gain', 30);
        $fatigueReduce = (int) $this->getConfig('interact_lift_fatigue_reduce', 15);

        $gameUser->mood = min(100, $gameUser->mood + $moodGain);
        $gameUser->fatigue = max(0, $gameUser->fatigue - $fatigueReduce);
        $gameUser->save();

        return [
            'action' => 'lift',
            'mood_gain' => $moodGain,
            'fatigue_reduce' => $fatigueReduce,
            'mood' => $gameUser->mood,
            'fatigue' => $gameUser->fatigue,
            'cooldown' => $cooldown,
            'message' => '兔子被举高高，兴奋地跳跃！',
        ];
    }

    private function getConfig(string $key, $default = null)
    {
        $item = ConfigItem::where('code', 'app_cmspro_rabbitmath_' . $key)->first();
        return $item ? $item->value : $default;
    }
}
