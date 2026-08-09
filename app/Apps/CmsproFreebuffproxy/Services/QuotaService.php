<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use App\Apps\CmsproFreebuffproxy\Models\ModelQuota;

/**
 * 配额管理服务
 *
 * 基于太平洋时区按日统计账号各模型的配额消耗，并通过条件原子更新防止并发超卖。
 */
class QuotaService
{
    protected StreakService $streakService;

    public function __construct(StreakService $streakService)
    {
        $this->streakService = $streakService;
    }

    public const BASE_QUOTA = 6;

    /**
     * 获取太平洋时区的当前日期
     *
     * @return string 形如 Y-m-d
     */
    public function pacificDate(): string
    {
        return (new \DateTime('now', new \DateTimeZone('America/Los_Angeles')))->format('Y-m-d');
    }

    /**
     * 获取账号当日配额上限（基础配额 + streak 奖励）
     *
     * @return int 当日配额上限
     */
    public function getDailyLimit(Account $account): int
    {
        $bonus = $this->streakService->getBonusSessions($account);
        return self::BASE_QUOTA + $bonus;
    }

    /**
     * 获取账号某模型当日已用配额
     *
     * @return int 已用配额数
     */
    public function getUsedCount(Account $account, string $modelId): int
    {
        $record = ModelQuota::where('account_id', $account->id)
            ->where('model_id', $modelId)
            ->where('quota_date', $this->pacificDate())
            ->first();

        return $record ? (int) $record->used_count : 0;
    }

    /**
     * 判断账号某模型是否还有剩余配额
     *
     * @return bool 是否还有配额
     */
    public function hasQuota(Account $account, string $modelId): bool
    {
        return $this->getUsedCount($account, $modelId) < $this->getDailyLimit($account);
    }

    /**
     * 记录一次配额消耗（成功调用后调用）
     *
     * 使用条件原子更新防止并发超卖：仅当 used_count < limit 时才自增。
     *
     * @return bool 是否成功消耗（false 表示配额已尽）
     */
    public function consume(Account $account, string $modelId): bool
    {
        $date = $this->pacificDate();
        $limit = $this->getDailyLimit($account);

        // 先确保记录存在
        ModelQuota::firstOrCreate(
            ['account_id' => $account->id, 'model_id' => $modelId, 'quota_date' => $date],
            ['used_count' => 0]
        );

        // 条件原子更新：仅当 used_count < limit 时自增
        $affected = ModelQuota::where('account_id', $account->id)
            ->where('model_id', $modelId)
            ->where('quota_date', $date)
            ->where('used_count', '<', $limit)
            ->increment('used_count');

        return $affected > 0;
    }

    /**
     * 获取账号某模型的配额信息
     *
     * @return array 配额上限、已用、剩余与日期
     */
    public function getQuotaInfo(Account $account, string $modelId): array
    {
        $limit = $this->getDailyLimit($account);
        $used = $this->getUsedCount($account, $modelId);

        return [
            'limit'     => $limit,
            'used'      => $used,
            'remaining' => max(0, $limit - $used),
            'date'      => $this->pacificDate(),
        ];
    }
}
