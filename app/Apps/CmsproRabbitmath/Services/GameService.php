<?php

namespace App\Apps\CmsproRabbitmath\Services;

use App\Apps\CmsproRabbitmath\Models\GameRecord;
use App\Apps\CmsproRabbitmath\Models\GameUser;
use App\Apps\CmsproRabbitmath\Models\WrongQuestion;
use App\Apps\CmsproRabbitmath\Models\DailyStat;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Apps\CmsproRabbitmath\Services\MonthlyChallengeService;

class GameService
{
    protected QuestionService $questionService;

    public function __construct(QuestionService $questionService)
    {
        $this->questionService = $questionService;
    }

    /**
     * 开始一轮正常闯关
     * @param GameUser $gameUser 用户游戏数据
     * @param int|null $bankLevel 指定题库等级（可选，为null时使用当前进度等级）
     * @param int|null $timeLimit 指定时限（可选，为null时自动选择）
     */
    public function startRound(GameUser $gameUser, ?int $bankLevel = null, ?int $timeLimit = null): array
    {
        // 重置今日补救次数（如果是新的一天）
        $this->resetDailyCounters($gameUser);

        // 方案B：每日答题上限检查
        $this->checkDailyRoundsLimit($gameUser);

        // 子系统B：疲劳度检查 — 疲劳度达阈值时禁止开始新一轮闯关
        $fatigueBlockThreshold = (int) $this->getConfig('fatigue_block_threshold', 100);
        if ($gameUser->fatigue >= $fatigueBlockThreshold) {
            throw new \InvalidArgumentException('兔子累了，休息一下再继续吧！');
        }

        // 确定使用的题库等级
        $useBankLevel = $bankLevel ?? $gameUser->current_bank_level;
        $isMul = $this->isMulDiv($useBankLevel);

        // 获取该链的当前等级和时限
        $chainCurrentLevel = $isMul ? $gameUser->current_mul_level + 3 : $gameUser->current_bank_level;
        $chainMaxLevel = $isMul ? $gameUser->max_mul_level + 3 : $gameUser->max_bank_level;

        // 校验：只能选择已解锁的等级
        if ($useBankLevel > $chainMaxLevel) {
            throw new \InvalidArgumentException('该题库等级尚未解锁');
        }

        // 计算该等级可用的时限集合
        $initialTimeLimit = (int) $this->getConfig('initial_time_limit', 10);
        $minTimeLimit = (int) $this->getConfig('min_time_limit', 3);

        $bestRecord = $gameUser->bank_level_records[$useBankLevel] ?? null;
        if ($bestRecord !== null) {
            // 有最佳记录：根据平均用时计算最快可选限时
            $questionsPerRound = (int) $this->getConfig('questions_per_round', 6);
            $fastestAllowed = (int) ceil($bestRecord / $questionsPerRound);
            $fastestAllowed = max($fastestAllowed, $minTimeLimit);
            $availableLimits = range($fastestAllowed, $initialTimeLimit);
        } else {
            // 无记录：仅初始终限可用
            $availableLimits = [$initialTimeLimit];
        }

        // 确定使用的时限
        if ($timeLimit !== null) {
            if (!in_array($timeLimit, $availableLimits)) {
                throw new \InvalidArgumentException('该时限不可用，请选择可用时限');
            }
            $useTimeLimit = $timeLimit;
        } else {
            $useTimeLimit = $initialTimeLimit;
        }

        $questions = $this->questionService->generateRound($useBankLevel, $this->getConfig('questions_per_round', 6));

        // 记录闯关开始
        $record = GameRecord::create([
            'user_id' => $gameUser->user_id,
            'round_type' => 'normal',
            'bank_level' => $useBankLevel,
            'time_limit' => $useTimeLimit,
            'questions_json' => $questions,
            'is_passed' => 0,
            'duration' => 0,
            'started_at' => now()->format('Y-m-d H:i:s'),
        ]);

        // 下发题目（含答案，用于前端即时判题反馈；口算题答案简单，隐藏不影响防刷）
        return [
            'record_id' => $record->id,
            'questions' => $questions,
            'time_limit' => $useTimeLimit,
            'bank_level' => $useBankLevel,
            'bank_level_desc' => GameUser::$bankLevelDesc[$useBankLevel],
            'is_current_level' => $useBankLevel === $gameUser->current_bank_level,
            'consecutive_pass_rounds' => $gameUser->consecutive_pass_rounds,
        ];
    }

    /**
     * 提交闯关结果
     */
    public function submitRound(GameUser $gameUser, int $recordId, array $answers, int $duration): array
    {
        $record = GameRecord::findOrFail($recordId);

        // 漏洞E修复：归属校验 — 记录必须属于当前用户
        if ($record->user_id !== $gameUser->user_id) {
            throw new \Illuminate\Auth\Access\AuthorizationException('无权操作此记录');
        }

        // 漏洞E修复：重复提交校验 — 已提交过的记录不允许再次提交
        if ($record->answers_json !== null) {
            throw new \InvalidArgumentException('该轮次已提交，不可重复提交');
        }

        // 方案C：答题时间合理性校验
        $this->validateDuration($record, $duration, count($record->questions_json));

        $questions = $record->questions_json;

        // 计算正确数
        $correctCount = 0;
        $wrongQuestions = [];
        $questionDetails = []; // 每题对错详情，供前端结果页展示
        foreach ($questions as $index => $question) {
            $userAnswer = $answers[$index] ?? -1;
            $isCorrect = ($userAnswer >= 0 && $userAnswer == $question['answer']);
            if ($isCorrect) {
                $correctCount++;
            } else {
                $wrongQuestions[] = [
                    'question' => $question,
                    'user_answer' => $userAnswer,
                ];
            }
            $questionDetails[] = [
                'expression' => $question['expression'],
                'user_answer' => $userAnswer,
                'correct_answer' => $question['answer'],
                'is_correct' => $isCorrect,
            ];
        }

        $isPassed = $correctCount === count($questions);
        $record->update([
            'answers_json' => $answers,
            'is_passed' => $isPassed ? 1 : 0,
            'duration' => $duration,
        ]);

        // 处理错题
        foreach ($wrongQuestions as $wrong) {
            $this->recordWrongQuestion($gameUser, $wrong['question'], $wrong['user_answer']);
        }

        // 更新每日统计
        $this->updateDailyStats($gameUser, $isPassed, $correctCount, count($questions), $duration);

        $result = [
            'is_passed' => $isPassed,
            'correct_count' => $correctCount,
            'total_count' => count($questions),
            'duration' => $duration,
            'time_limit' => $record->time_limit,
            'question_details' => $questionDetails,
        ];

        if ($isPassed) {
            $result = array_merge($result, $this->handlePass($gameUser, $record));
        } else {
            $result = array_merge($result, $this->handleFail($gameUser));
        }

        // 子系统B：闯关完成增加疲劳度（无论达标与否）
        $gameUser->fatigue = min(100, $gameUser->fatigue + (int) $this->getConfig('fatigue_per_round', 25));
        $gameUser->save();

        // 练习休息提醒
        $result['rest_reminder'] = $this->checkRestReminder($gameUser);

        // 卡壳状态检测
        $stuckStatus = $this->checkStuckStatus($gameUser);
        if ($stuckStatus) {
            $result['stuck_status'] = $stuckStatus;
        }

        // 月度挑战进度更新
        try {
            $challengeService = app(MonthlyChallengeService::class);
            $challengeRewards = $challengeService->updateOnRoundComplete(
                $gameUser->user_id,
                $result['is_passed'],
                $result['correct_count'],
                $result['total_count']
            );
            if (!empty($challengeRewards)) {
                $result['monthly_challenge_rewards'] = $challengeRewards;
            }
        } catch (\Throwable $e) {
            Log::warning('月度挑战进度更新失败：' . $e->getMessage());
        }

        return $result;
    }

    /**
     * 达标处理
     * 混合模式：日常达标发1碎片，每日达标翻倍轮直接发1完整食物（大奖）
     * 整体包入事务：保证 bonus_claimed 标记、碎片/食物发放、gameUser 持久化的一致性
     * 并配合 lockForUpdate 防止并发请求重复触发达标翻倍
     */
    private function handlePass(GameUser $gameUser, GameRecord $record): array
    {
        return DB::transaction(function () use ($gameUser, $record) {
            $bankLevel = $record->bank_level;
            $isMul = $this->isMulDiv($bankLevel);

            // 更新连续达标轮次（按链独立追踪）
            if ($isMul) {
                $gameUser->mul_consecutive_pass_rounds += 1;
            } else {
                $gameUser->consecutive_pass_rounds += 1;
            }
            $gameUser->stage_pass_rounds += 1;

            // 更新该等级最佳记录
            $this->updateBankLevelRecord($gameUser, $bankLevel, $record->duration);

            // 判断是否为"每日达标翻倍"轮次
            // 注：updateDailyStats() 已在 submitRound() 中先执行，rounds_passed 已是本轮达标后的值
            // 加 lockForUpdate：行级锁防止并发请求同时读到 bonus_claimed=0 导致重复发放
            $standardRounds = $this->getStandardRounds();
            $dailyStat = DailyStat::where('user_id', $gameUser->user_id)
                ->whereDate('stat_date', today())
                ->lockForUpdate()
                ->first();
            $isBonusRound = $dailyStat
                && $dailyStat->rounds_passed == $standardRounds
                && (int) $dailyStat->bonus_claimed === 0;

            // 心情值低落时碎片产出惩罚（可配置比例，默认0.5=减半）
            $fragmentType = $this->awardRandomFragment($gameUser);

            // 达标翻倍轮：直接发1完整食物作为大奖
            $bonusFood = $isBonusRound ? $this->awardRandomFood($gameUser) : null;

            // 标记今日已发放达标翻倍奖励（$isBonusRound 为 true 时 $dailyStat 必非 null）
            if ($isBonusRound) {
                $dailyStat->bonus_claimed = 1;
                $dailyStat->save();
            }

            // 检查是否需要升级（连续达标轮次达到升级阈值）
            $upgradeResult = $this->checkUpgrade($gameUser, $bankLevel);

            // 连续达标进度激励
            $milestone = $this->checkMilestone($gameUser, $bankLevel);

            $gameUser->save();

            return [
                'fragment_type' => $fragmentType,
                'bonus_food' => $bonusFood,
                'is_bonus_round' => $isBonusRound,
                'upgrade' => $upgradeResult,
                'milestone' => $milestone,
                'consecutive_pass_rounds' => $isMul ? $gameUser->mul_consecutive_pass_rounds : $gameUser->consecutive_pass_rounds,
                'stage_pass_rounds' => $gameUser->stage_pass_rounds,
            ];
        });
    }

    /**
     * 随机发放一个碎片（胡萝卜或牛奶）并累加到用户库存
     * 心情值低于阈值时，碎片产出受惩罚（按配置比例减产）
     * v2.2.1：达成每日喂食目标后碎片翻倍
     * @return string 碎片类型 'carrot' 或 'milk'
     */
    private function awardRandomFragment(GameUser $gameUser): string
    {
        // 心情值低落惩罚：低心情时碎片产出减半（可配置）
        $moodThreshold = (int) $this->getConfig('mood_sad_threshold', 30);
        $penaltyRatio = (float) $this->getConfig('mood_low_fragment_penalty', 0.5);
        if ($gameUser->mood < $moodThreshold && mt_rand() / mt_getrandmax() > $penaltyRatio) {
            return 'none'; // 心情低落时按概率不发碎片
        }

        // v2.2.1：达成每日喂食目标后碎片翻倍倍数
        $rabbitService = new RabbitService();
        $multiplier = $rabbitService->isDailyTargetAchieved($gameUser->user_id)
            ? (int) rabbitmath_config('target_bonus_fragment_multiplier', 2)
            : 1;

        $fragmentType = random_int(0, 1) === 1 ? 'carrot' : 'milk';
        if ($fragmentType === 'carrot') {
            $gameUser->food_carrot_fragments += $multiplier;
        } else {
            $gameUser->food_milk_fragments += $multiplier;
        }
        return $fragmentType;
    }

    /**
     * 随机发放一份食物（胡萝卜或牛奶）并累加到用户库存
     * @return string 食物类型 'carrot' 或 'milk'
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
     * 获取每日标准轮次（动态计算 = 每日喂食目标 × 碎片合成数）
     * daily_standard_rounds 配置项保留用于后台显示，实际运行时以此方法计算值为准
     */
    private function getStandardRounds(): int
    {
        $feedingTarget = (int) $this->getConfig('daily_feeding_target', 10);
        $fragmentsPerFood = (int) $this->getConfig('fragments_per_food', 5);
        return max(1, $feedingTarget * $fragmentsPerFood);
    }

    /**
     * 未达标处理
     */
    private function handleFail(GameUser $gameUser): array
    {
        return [
            'can_remedy' => $gameUser->today_remedy_count < $this->getConfig('remedy_limit_per_day', 2),
            'remedy_remaining' => $this->getConfig('remedy_limit_per_day', 2) - $gameUser->today_remedy_count,
            'message' => '这轮没通过，可以试试补救关哦！',
        ];
    }

    /**
     * 补救关
     */
    public function startRemedy(GameUser $gameUser, ?int $bankLevel = null): array
    {
        if ($gameUser->today_remedy_count >= $this->getConfig('remedy_limit_per_day', 2)) {
            return ['error' => '今日补救次数已用完'];
        }

        $gameUser->today_remedy_count += 1;
        $gameUser->save();

        // 根据链选择当前等级和时限
        $useBankLevel = $bankLevel ?? $gameUser->current_bank_level;
        $isMul = $this->isMulDiv($useBankLevel);
        $chainCurrentLevel = $isMul ? $gameUser->current_mul_level + 3 : $gameUser->current_bank_level;
        $chainCurrentTimeLimit = $isMul ? $gameUser->mul_time_limit : $gameUser->current_time_limit;

        $questions = $this->questionService->generateRemedyRound($chainCurrentLevel, 3);
        $remedyTimeLimit = $chainCurrentTimeLimit + 10;

        $record = GameRecord::create([
            'user_id' => $gameUser->user_id,
            'round_type' => 'remedy',
            'bank_level' => $chainCurrentLevel,
            'time_limit' => $remedyTimeLimit,
            'questions_json' => $questions,
            'is_passed' => 0,
            'duration' => 0,
            'started_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return [
            'record_id' => $record->id,
            'questions' => $questions,
            'time_limit' => $remedyTimeLimit,
            'round_type' => 'remedy',
        ];
    }

    /**
     * 补救关提交
     */
    public function submitRemedy(GameUser $gameUser, int $recordId, array $answers, int $duration): array
    {
        $record = GameRecord::findOrFail($recordId);

        // 归属校验
        if ($record->user_id !== $gameUser->user_id) {
            throw new \Illuminate\Auth\Access\AuthorizationException('无权操作此记录');
        }

        // 重复提交校验
        if ($record->answers_json !== null) {
            throw new \InvalidArgumentException('该轮次已提交，不可重复提交');
        }

        // 时间校验
        $this->validateDuration($record, $duration, count($record->questions_json));

        $questions = $record->questions_json;

        $correctCount = 0;
        foreach ($questions as $index => $question) {
            if (($answers[$index] ?? null) == $question['answer']) {
                $correctCount++;
            }
        }

        $isPassed = $correctCount === count($questions);
        $record->update([
            'answers_json' => $answers,
            'is_passed' => $isPassed ? 1 : 0,
            'duration' => $duration,
        ]);

        // 补救关的错题同样记录到错题本
        foreach ($questions as $index => $question) {
            $userAnswer = $answers[$index] ?? '';
            if ($userAnswer === '' || $userAnswer != $question['answer']) {
                $this->recordWrongQuestion($gameUser, $question, $userAnswer);
            }
        }

        $totalQuestionCount = count($questions);

        if ($isPassed) {
            // 补救成功：保留连续轮次，但本次不计入达标轮次
            // 不发放食物
            return [
                'is_passed' => true,
                'correct_count' => $correctCount,
                'total_count' => $totalQuestionCount,
                'message' => '补救成功！继续加油闯关吧！',
                'food_type' => null,  // 补救不发放食物
            ];
        }

        // 补救失败：连续轮次清零（按链独立）
        $isMul = $this->isMulDiv($record->bank_level);
        if ($isMul) {
            $gameUser->mul_consecutive_pass_rounds = 0;
        } else {
            $gameUser->consecutive_pass_rounds = 0;
        }
        $gameUser->save();

        return [
            'is_passed' => false,
            'correct_count' => $correctCount,
            'total_count' => $totalQuestionCount,
            'message' => '补救没通过，没关系，重新开始闯关吧！',
            'consecutive_reset' => true,
        ];
    }

    /**
     * 复习关
     */
    public function startReview(GameUser $gameUser, ?int $bankLevel = null): array
    {
        $useBankLevel = $bankLevel ?? $gameUser->current_bank_level;
        $isMul = $this->isMulDiv($useBankLevel);
        $chainCurrentLevel = $isMul ? $gameUser->current_mul_level + 3 : $gameUser->current_bank_level;
        $chainCurrentTimeLimit = $isMul ? $gameUser->mul_time_limit : $gameUser->current_time_limit;

        $questions = $this->questionService->generateReviewRound($chainCurrentLevel, $chainCurrentTimeLimit, 5);
        $reviewTimeLimit = $chainCurrentTimeLimit + 3;

        $record = GameRecord::create([
            'user_id' => $gameUser->user_id,
            'round_type' => 'review',
            'bank_level' => $chainCurrentLevel,
            'time_limit' => $reviewTimeLimit,
            'questions_json' => $questions,
            'is_passed' => 0,
            'duration' => 0,
            'started_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return [
            'record_id' => $record->id,
            'questions' => $questions,
            'time_limit' => $reviewTimeLimit,
            'round_type' => 'review',
        ];
    }

    /**
     * 检查升级条件
     */
    private function checkUpgrade(GameUser $gameUser, int $bankLevel): ?array
    {
        $upgradeThreshold = $this->getConfig('consecutive_for_upgrade', 10);
        $minTimeLimit = $this->getConfig('min_time_limit', 3);
        $initialTimeLimit = $this->getConfig('initial_time_limit', 10);
        $isMul = $this->isMulDiv($bankLevel);

        // 获取该链的当前值和引用
        $consecutivePass = $isMul ? $gameUser->mul_consecutive_pass_rounds : $gameUser->consecutive_pass_rounds;
        $currentTimeLimit = $isMul ? $gameUser->mul_time_limit : $gameUser->current_time_limit;

        // 时限升级：连续达标轮次达到阈值
        if ($consecutivePass >= $upgradeThreshold) {
            if ($currentTimeLimit > $minTimeLimit) {
                // 时限缩短1秒
                if ($isMul) {
                    $gameUser->mul_time_limit -= 1;
                    $gameUser->mul_consecutive_pass_rounds = 0;
                    $gameUser->mul_stuck_days = 0;
                } else {
                    $gameUser->current_time_limit -= 1;
                    $gameUser->consecutive_pass_rounds = 0;
                    $gameUser->stuck_days = 0;
                }

                $newTimeLimit = $isMul ? $gameUser->mul_time_limit : $gameUser->current_time_limit;
                return [
                    'type' => 'time_limit_upgrade',
                    'new_time_limit' => $newTimeLimit,
                    'message' => "太棒了！答题时限缩短到{$newTimeLimit}秒！",
                ];
            }

            // 时限已到最低，检查题库升级
            if ($isMul) {
                $nextMulLevel = $gameUser->current_mul_level + 1;
                if ($nextMulLevel <= 2) {
                    $gameUser->current_mul_level = $nextMulLevel;
                     $gameUser->max_mul_level = max($gameUser->max_mul_level, $nextMulLevel);
                     $gameUser->mul_time_limit = $initialTimeLimit;
                     $gameUser->mul_consecutive_pass_rounds = 0;
                     $gameUser->mul_stuck_days = 0;

                    $nextBankLevel = $nextMulLevel + 3;
                    return [
                        'type' => 'bank_level_upgrade',
                        'new_bank_level' => $nextBankLevel,
                        'new_bank_level_desc' => GameUser::$bankLevelDesc[$nextBankLevel],
                        'new_time_limit' => $initialTimeLimit,
                        'message' => "乘除法升级了！开放" . GameUser::$bankLevelDesc[$nextBankLevel] . "！",
                    ];
                }
                // 最高等级，重置连续轮次
                $gameUser->mul_consecutive_pass_rounds = 0;
                return [
                    'type' => 'max_level',
                    'message' => '乘除法已达到最高难度，继续保持！',
                ];
            } else {
                // 加减法升级
                $nextBankLevel = $gameUser->current_bank_level + 1;
                if ($nextBankLevel <= 3) {
                    $gameUser->current_bank_level = $nextBankLevel;
                    $gameUser->max_bank_level = max($gameUser->max_bank_level, $nextBankLevel);
                    $gameUser->current_time_limit = $initialTimeLimit;
                    $gameUser->consecutive_pass_rounds = 0;
                    $gameUser->stuck_days = 0;

                    return [
                        'type' => 'bank_level_upgrade',
                        'new_bank_level' => $nextBankLevel,
                        'new_bank_level_desc' => GameUser::$bankLevelDesc[$nextBankLevel],
                        'new_time_limit' => $initialTimeLimit,
                        'message' => "题目升级了！开放" . GameUser::$bankLevelDesc[$nextBankLevel] . "！",
                    ];
                }
                // 最高等级，重置连续轮次
                $gameUser->consecutive_pass_rounds = 0;
                return [
                    'type' => 'max_level',
                    'message' => '你已经达到最高难度了，继续保持！',
                ];
            }
        }

        return null;
    }

    /**
     * 检查连续达标进度激励
     */
    private function checkMilestone(GameUser $gameUser, int $bankLevel): ?array
    {
        $threshold = $this->getConfig('consecutive_for_upgrade', 10);
        $rounds = $this->isMulDiv($bankLevel) ? $gameUser->mul_consecutive_pass_rounds : $gameUser->consecutive_pass_rounds;

        if ($rounds === 3) {
            return ['type' => 'encourage', 'message' => '连续3轮达标！小兔举起了加油牌！'];
        }
        if ($rounds === 6) {
            return [
                'type' => 'halfway_card',
                'message' => '连续6轮达标！获得进度纪念卡片！',
                'card' => [
                    'title' => '半程勇士卡',
                    'description' => '连续6轮达标闯关的荣誉证明',
                    'icon' => '🃏',
                ],
            ];
        }
        if ($rounds >= $threshold) {
            return ['type' => 'upgrade_ready', 'message' => '即将提速升级！'];
        }

        return null;
    }

    /**
     * 检查休息提醒
     */
    private function checkRestReminder(GameUser $gameUser): bool
    {
        // 从每日统计数据获取达标轮次，避免重复查询 GameRecord 表
        $stat = DailyStat::where('user_id', $gameUser->user_id)
            ->whereDate('stat_date', today())
            ->first();

        if (!$stat) return false;

        return $stat->rounds_played >= 5 && $stat->rounds_played % 5 === 0;
    }

    /**
     * 记录错题
     */
    private function recordWrongQuestion(GameUser $gameUser, array $question, $userAnswer): void
    {
        $existing = WrongQuestion::where('user_id', $gameUser->user_id)
            ->where('question_text', $question['expression'])
            ->first();

        if ($existing) {
            $existing->occurrence_count += 1;
            $existing->user_answer = $userAnswer;
            $existing->last_occurrence_time = now();
            $existing->is_mastered = 0;
            $existing->save();
        } else {
            WrongQuestion::create([
                'user_id' => $gameUser->user_id,
                'question_text' => $question['expression'],
                'correct_answer' => $question['answer'],
                'user_answer' => $userAnswer,
                'bank_level' => $gameUser->current_bank_level,
                'occurrence_count' => 1,
                'last_occurrence_time' => now()->format('Y-m-d H:i:s'),
                'is_mastered' => 0,
            ]);
        }
    }

    /**
     * 更新每日统计
     */
    private function updateDailyStats(GameUser $gameUser, bool $isPassed, int $correctCount, int $totalCount, int $duration): void
    {
        $today = today();
        $stat = DailyStat::where('user_id', $gameUser->user_id)
            ->whereDate('stat_date', $today)
            ->first();

        if ($stat) {
            $stat->rounds_played += 1;
            if ($isPassed) $stat->rounds_passed += 1;
            $stat->correct_count += $correctCount;
            $stat->total_count += $totalCount;
            $stat->avg_duration = $stat->total_count > 0
                ? round(($stat->avg_duration * ($stat->total_count - $totalCount) + $duration) / $stat->total_count, 2)
                : $duration;
            $stat->save();
        } else {
            DailyStat::create([
                'user_id' => $gameUser->user_id,
                'stat_date' => $today->format('Y-m-d'),
                'rounds_played' => 1,
                'rounds_passed' => $isPassed ? 1 : 0,
                'correct_count' => $correctCount,
                'total_count' => $totalCount,
                'avg_duration' => round($duration / $totalCount, 2),
            ]);
        }
    }

    /**
     * 重置每日计数器
     */
    private function resetDailyCounters(GameUser $gameUser): void
    {
        $today = today();

        // last_active_date 是 Carbon 实例（date cast），统一用 format 比较，避免类型不一致
        $lastDate = $gameUser->last_active_date ? $gameUser->last_active_date->format('Y-m-d') : null;
        $todayStr = $today->format('Y-m-d');

        if ($lastDate !== $todayStr) {
            // 新的一天，重置计数器
            $gameUser->today_remedy_count = 0;
            $gameUser->is_checked_today = 0;

            // 更新连续打卡天数
            $yesterday = now()->subDay()->format('Y-m-d');
            if ($lastDate === $yesterday) {
                $gameUser->consecutive_check_days += 1;
            } elseif ($gameUser->last_active_date !== null) {
                $gameUser->consecutive_check_days = 1;
            } else {
                $gameUser->consecutive_check_days = 1;
            }

            // 递增卡壳天数：每次新的一天登录时 stuck_days +1（两条链独立）
            // 当 checkUpgrade() 触发升级（时限压缩或题库进阶）时会自动将 stuck_days 重置为 0
            if ($gameUser->last_active_date !== null) {
                $gameUser->stuck_days += 1;
                $gameUser->mul_stuck_days += 1;
            }

            $gameUser->last_active_date = $todayStr;
            $gameUser->save();
        }
    }

    /**
     * 检查卡壳状态（两条链独立检查）
     */
    public function checkStuckStatus(GameUser $gameUser): ?array
    {
        $stuckThreshold = $this->getConfig('stuck_days_threshold', 15);

        if ($gameUser->stuck_days >= $stuckThreshold) {
            return [
                'is_stuck' => true,
                'chain' => 'addsub',
                'stuck_days' => $gameUser->stuck_days,
                'message' => '看起来在加减法遇到困难了，试试复习关巩固基础吧！',
            ];
        }

        if ($gameUser->mul_stuck_days >= $stuckThreshold) {
            return [
                'is_stuck' => true,
                'chain' => 'muldiv',
                'stuck_days' => $gameUser->mul_stuck_days,
                'message' => '看起来在乘除法遇到困难了，试试复习关巩固基础吧！',
            ];
        }

        return null;
    }

    /**
     * 读取配置值
     */
    private function getConfig(string $key, $default = null)
    {
        static $configCache = [];

        if (!array_key_exists($key, $configCache)) {
            $item = ConfigItem::where('code', 'app_cmspro_rabbitmath_' . $key)->first();
            $configCache[$key] = $item ? $item->value : $default;
        }

        return $configCache[$key];
    }

    /**
     * 方案C：答题时间合理性校验
     * - 服务端通过 started_at 计算实际耗时，与客户端 duration 比对
     * - duration 不能小于 最低单题用时 × 题目数
     * - 服务端实际耗时与 duration 偏差不超过阈值
     */
    private function validateDuration(GameRecord $record, int $duration, int $questionCount): void
    {
        // 校验1：最低答题用时 — 每题至少 min_seconds_per_question 秒
        $minSecondsPerQuestion = (float) $this->getConfig('min_seconds_per_question', 0.5);
        $minDuration = (int) ceil($minSecondsPerQuestion * $questionCount);
        if ($duration < $minDuration) {
            throw new \InvalidArgumentException("答题时间异常，每题至少需要{$minSecondsPerQuestion}秒");
        }

        // 校验2：服务端实际耗时与客户端上报 duration 的偏差检查
        if ($record->started_at) {
            $serverElapsed = abs(now()->diffInSeconds($record->started_at));
            // 允许最大偏差：服务端实际耗时 × 50%（容忍网络延迟），但不低于5秒
            $maxAllowedDuration = max($serverElapsed * 1.5, 5);
            if ($duration > $maxAllowedDuration) {
                throw new \InvalidArgumentException('答题时间异常，上报时长与实际不符');
            }
        }
    }

    /**
     * 方案B：每日答题上限检查
     */
    private function checkDailyRoundsLimit(GameUser $gameUser): void
    {
        $dailyLimit = (int) $this->getConfig('daily_rounds_limit', 30);
        if ($dailyLimit <= 0) {
            return; // 0 表示不限制
        }

        $todayPlayed = GameRecord::where('user_id', $gameUser->user_id)
            ->whereDate('create_time', today())
            ->count();

        if ($todayPlayed >= $dailyLimit) {
            throw new \InvalidArgumentException("今日闯关次数已达上限（{$dailyLimit}轮），请明天再来");
        }
    }

    /**
     * 判断题库等级是否属于乘除法链
     */
    private function isMulDiv(int $bankLevel): bool
    {
        return ($bankLevel === 4 || $bankLevel === 5);
    }

    /**
     * 获取指定链的当前时限
     */
    private function getCurrentTimeLimit(GameUser $gameUser, int $bankLevel): int
    {
        return $this->isMulDiv($bankLevel) ? $gameUser->mul_time_limit : $gameUser->current_time_limit;
    }

    /**
     * 更新该等级最佳记录（仅当本次用时比记录快时更新）
     */
    private function updateBankLevelRecord(GameUser $gameUser, int $bankLevel, int $duration): void
    {
        $records = $gameUser->bank_level_records ?? [];
        $best = $records[$bankLevel] ?? null;
        if ($best === null || $duration < $best) {
            $records[$bankLevel] = $duration;
            $gameUser->bank_level_records = $records;
            $gameUser->save();
        }
    }
}
