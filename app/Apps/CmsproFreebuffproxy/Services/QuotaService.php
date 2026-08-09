<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use App\Apps\CmsproFreebuffproxy\Models\ModelQuota;
use Illuminate\Support\Facades\DB;

class QuotaService
{
    protected StreakService $streakService;

    public function __construct(StreakService $streakService)
    {
        $this->streakService = $streakService;
    }

    public const BASE_QUOTA = 6;

    public function pacificDate(): string
    {
        return (new \DateTime('now', new \DateTimeZone('America/Los_Angeles')))->format('Y-m-d');
    }

    public function getDailyLimit(Account $account): int
    {
        $bonus = $this->streakService->getBonusSessions($account);
        return self::BASE_QUOTA + $bonus;
    }

    public function getUsedCount(Account $account, string $modelId): int
    {
        $record = ModelQuota::where('account_id', $account->id)
            ->where('model_id', $modelId)
            ->where('quota_date', $this->pacificDate())
            ->first();

        return $record ? (int) $record->used_count : 0;
    }

    public function hasQuota(Account $account, string $modelId): bool
    {
        return $this->getUsedCount($account, $modelId) < $this->getDailyLimit($account);
    }

    public function consume(Account $account, string $modelId): void
    {
        $date = $this->pacificDate();

        ModelQuota::updateOrCreate(
            ['account_id' => $account->id, 'model_id' => $modelId, 'quota_date' => $date],
            ['used_count' => DB::raw('used_count + 1')]
        );
    }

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
