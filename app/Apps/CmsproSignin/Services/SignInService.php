<?php

namespace App\Apps\CmsproSignin\Services;

use App\Apps\CmsproSignin\Models\SignInExtension;
use App\Apps\CmsproSignin\Models\SignInRecord;
use App\Apps\CmsproSignin\Models\SignInReward;
use App\Apps\CmsproSignin\Models\SignInTreasure;
use App\Apps\CmsproSignin\Services\SlotMachineService;
use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Services\AccountService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

class SignInService
{
    /**
     * 用户签到
     */
    public function signIn(int $userId): array
    {
        $today = now()->toDateString();

        // 检查今日是否已签到
        if ($this->isSignedToday($userId)) {
            return ApiResponse::error(40001, '今日已签到');
        }

        // 计算连续天数
        $continuousDays = $this->calculateContinuousDays($userId);

        // 获取奖励积分
        $defaultPoints = $this->getConfigValue('default_points', 5);
        $rewardPoints = SignInReward::getPointsByDay($continuousDays, (int) $defaultPoints);

        // 拓展触发（老虎机和宝箱互斥，先判定老虎机）
        $treasureTriggered = false;
        $treasurePoints = 0;
        $treasureName = '';
        $slotMachineTriggered = false;
        $slotMachineResult = null;

        if ($this->isSlotMachineEnabled()) {
            $slotMachineResult = $this->triggerSlotMachine();
            if ($slotMachineResult) {
                $slotMachineTriggered = true;
            }
        }

        // 老虎机未触发时才判定宝箱
        if (!$slotMachineTriggered && $this->isTreasureEnabled()) {
            $treasureResult = $this->triggerTreasure();
            if ($treasureResult) {
                $treasureTriggered = true;
                $treasurePoints = $treasureResult['points'];
                $treasureName = $treasureResult['name'];
            }
        }

        // 写入签到记录
        $record = SignInRecord::create([
            'user_id' => $userId,
            'sign_date' => $today,
            'continuous_days' => $continuousDays,
            'reward_points' => $rewardPoints,
            'treasure_triggered' => $treasureTriggered ? 1 : 0,
            'treasure_points' => $treasurePoints,
            'slot_machine_triggered' => $slotMachineTriggered ? 1 : 0,
            'slot_machine_points' => $slotMachineTriggered ? ($slotMachineResult['points'] ?? 0) : 0,
            'source' => 'cmspro.signin',
            'ip' => request()->ip(),
            'status' => 1,
        ]);

        // 发放积分
        $slotMachineDesc = '';
        if ($slotMachineTriggered && $slotMachineResult) {
            $matchLabel = $slotMachineResult['match_type'] === 'three' ? '三连' : '两连';
            $slotMachineDesc = $slotMachineResult['match_symbol_name'] . ' ' . $matchLabel;
        }
        $this->rewardPoints($userId, $rewardPoints, $continuousDays, $treasureTriggered, $treasurePoints, $treasureName, $slotMachineTriggered, $slotMachineTriggered ? ($slotMachineResult['points'] ?? 0) : 0, $slotMachineDesc);

        return ApiResponse::success([
            'signed' => true,
            'continuous_days' => $continuousDays,
            'reward_points' => $rewardPoints,
            'treasure_triggered' => $treasureTriggered,
            'treasure_points' => $treasurePoints,
            'treasure_name' => $treasureName,
            'slot_machine_triggered' => $slotMachineTriggered,
            'slot_machine' => $slotMachineTriggered ? $slotMachineResult : null,
        ], '签到成功');
    }

    /**
     * 查询今日是否已签到
     */
    public function isSignedToday(int $userId): bool
    {
        return SignInRecord::getByUserAndDate($userId, now()->toDateString()) !== null;
    }

    /**
     * 获取用户签到状态
     */
    public function getUserStatus(int $userId): array
    {
        $today = now()->toDateString();
        $signedToday = $this->isSignedToday($userId);

        // 获取连续天数
        $continuousDays = 0;
        $latestRecord = SignInRecord::getLatestByUser($userId);
        if ($latestRecord) {
            $latestDate = $latestRecord->sign_date->toDateString();
            if ($latestDate === $today) {
                $continuousDays = $latestRecord->continuous_days;
            } elseif ($latestDate === now()->subDay()->toDateString()) {
                $continuousDays = $latestRecord->continuous_days;
            }
        }

        // 当月签到记录
        $month = now()->format('Y-m');
        $monthlyRecords = SignInRecord::getMonthlyByUser($userId, $month);

        // 查询用户积分余额（通过 Points 应用的 AccountService）
        $totalPoints = 0;
        try {
            $pointsType = PointsType::where('code', 'default')->where('status', 1)->first();
            if ($pointsType) {
                $pointsAccountService = app(AccountService::class);
                $totalPoints = $pointsAccountService->getBalance($userId, $pointsType->id);
            }
        } catch (\Throwable $e) {
            // 积分应用未安装或异常时静默处理，积分显示为0
            Log::warning('查询用户积分失败', ['user_id' => $userId, 'error' => $e->getMessage()]);
        }

        return [
            'signed_today' => $signedToday,
            'continuous_days' => $continuousDays,
            'monthly_records' => $monthlyRecords,
            'total_points' => $totalPoints,
        ];
    }

    /**
     * 获取用户当月签到记录
     */
    public function getMonthlyRecords(int $userId, string $month = ''): array
    {
        $month = $month ?: now()->format('Y-m');
        return SignInRecord::getMonthlyByUser($userId, $month);
    }

    /**
     * 获取签到记录列表（后台）
     */
    public function getRecordList(array $params): array
    {
        $query = SignInRecord::with('user');

        if (isset($params['user_id']) && $params['user_id'] !== '') {
            $query->where('user_id', $params['user_id']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->whereHas('user', function ($q) use ($params) {
                $q->where('username', 'like', "%{$params['keyword']}%")
                    ->orWhere('nickname', 'like', "%{$params['keyword']}%");
            });
        }

        if (isset($params['sign_date_start']) && $params['sign_date_start'] !== '') {
            $query->where('sign_date', '>=', $params['sign_date_start']);
        }

        if (isset($params['sign_date_end']) && $params['sign_date_end'] !== '') {
            $query->where('sign_date', '<=', $params['sign_date_end']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($record) {
            return $this->formatRecord($record);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 计算连续签到天数
     */
    protected function calculateContinuousDays(int $userId): int
    {
        $yesterday = now()->subDay()->toDateString();
        $yesterdayRecord = SignInRecord::getByUserAndDate($userId, $yesterday);

        if ($yesterdayRecord) {
            return $yesterdayRecord->continuous_days + 1;
        }

        return 1;
    }

    /**
     * 触发宝箱
     */
    protected function triggerTreasure(): ?array
    {
        // 检查宝箱拓展是否启用
        $extension = SignInExtension::getByCode('treasure_box');
        if (!$extension || !$extension->status->value) {
            return null;
        }

        // 获取触发概率
        $config = $extension->config ?? [];
        $probability = (float) ($config['trigger_probability'] ?? 30);

        // 概率判定
        $rand = mt_rand(1, 100);
        if ($rand > $probability) {
            return null;
        }

        // 随机抽取宝箱
        $treasure = SignInTreasure::drawRandom();
        if (!$treasure) {
            return null;
        }

        return [
            'name' => $treasure->name,
            'points' => $treasure->getRandomPoints(),
        ];
    }

    /**
     * 触发老虎机
     */
    protected function triggerSlotMachine(): ?array
    {
        // 检查老虎机拓展是否启用
        $extension = SignInExtension::getByCode('slot_machine');
        if (!$extension || !$extension->status->value) {
            return null;
        }

        // 获取触发概率
        $config = $extension->config ?? [];
        $probability = (float) ($config['trigger_probability'] ?? 20);

        // 概率判定
        $rand = mt_rand(1, 100);
        if ($rand > $probability) {
            return null;
        }

        // 执行抽奖
        $slotMachineService = app(SlotMachineService::class);
        return $slotMachineService->spin();
    }

    /**
     * 老虎机功能是否启用
     */
    protected function isSlotMachineEnabled(): bool
    {
        return (bool) $this->getConfigValue('slot_machine_enabled', '1');
    }

    /**
     * 发放积分
     */
    protected function rewardPoints(int $userId, int $rewardPoints, int $continuousDays, bool $treasureTriggered, int $treasurePoints, string $treasureName, bool $slotMachineTriggered = false, int $slotMachinePoints = 0, string $slotMachineDesc = ''): void
    {
        if (!$this->isPointsEnabled()) {
            return;
        }

        // 检查积分应用是否可用
        if (!class_exists(AccountService::class)) {
            return;
        }

        $pointsTypeId = $this->getPointsTypeId();
        if (!$pointsTypeId) {
            return;
        }

        try {
            $accountService = app(AccountService::class);

            // 发放签到基础积分
            if ($rewardPoints > 0) {
                $accountService->earn(
                    $userId,
                    $pointsTypeId,
                    $rewardPoints,
                    'cmspro.signin',
                    '',
                    "每日签到奖励，连续第{$continuousDays}天"
                );
            }

            // 发放宝箱积分
            if ($treasureTriggered && $treasurePoints > 0) {
                $accountService->earn(
                    $userId,
                    $pointsTypeId,
                    $treasurePoints,
                    'cmspro.signin.treasure',
                    '',
                    "签到宝箱奖励：{$treasureName}"
                );
            }

            // 发放老虎机积分
            if ($slotMachineTriggered && $slotMachinePoints > 0) {
                $accountService->earn(
                    $userId,
                    $pointsTypeId,
                    $slotMachinePoints,
                    'cmspro.signin.slot_machine',
                    '',
                    "签到老虎机奖励：{$slotMachineDesc}"
                );
            }
        } catch (\Throwable $e) {
            Log::error('签到积分发放失败', [
                'user_id' => $userId,
                'reward_points' => $rewardPoints,
                'treasure_points' => $treasurePoints,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 获取积分类型ID
     * 优先读取后台配置的积分类型，未配置或为0时回退到默认积分类型
     */
    protected function getPointsTypeId(): ?int
    {
        if (!class_exists(PointsType::class)) {
            return null;
        }

        // 优先读取后台配置的积分类型
        $configTypeId = $this->getConfigValue('points_type_id', '0');
        if ($configTypeId && (int) $configTypeId > 0) {
            $type = PointsType::where('id', (int) $configTypeId)->where('status', 1)->first();
            if ($type) {
                return $type->id;
            }
        }

        // 回退到默认积分类型
        $defaultType = PointsType::where('code', 'default')->where('status', 1)->first();
        return $defaultType ? $defaultType->id : null;
    }

    /**
     * 积分功能是否启用
     */
    protected function isPointsEnabled(): bool
    {
        return (bool) $this->getConfigValue('points_enabled', '1');
    }

    /**
     * 宝箱功能是否启用
     */
    protected function isTreasureEnabled(): bool
    {
        return (bool) $this->getConfigValue('treasure_enabled', '1');
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_signin_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 格式化签到记录
     */
    protected function formatRecord(SignInRecord $record): array
    {
        $user = $record->user;
        return [
            'id' => $record->id,
            'user_id' => $record->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'sign_date' => $record->sign_date ? $record->sign_date->format('Y-m-d') : '',
            'continuous_days' => $record->continuous_days,
            'reward_points' => $record->reward_points,
            'treasure_triggered' => $record->treasure_triggered,
            'treasure_points' => $record->treasure_points,
            'slot_machine_triggered' => $record->slot_machine_triggered,
            'slot_machine_points' => $record->slot_machine_points,
            'source' => $record->source,
            'ip' => $record->ip,
            'status' => $record->status->value,
            'create_time' => $record->create_time ? $record->create_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
