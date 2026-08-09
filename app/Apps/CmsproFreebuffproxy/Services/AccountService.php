<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 账号管理服务
 *
 * 负责可用账号的选取（含并发行锁）、使用状态更新、认证失效/恢复、连通性测试与统计。
 */
class AccountService
{
    protected FreebuffApiClient $client;
    protected SlotService $slotService;
    protected QuotaService $quotaService;

    public function __construct(
        FreebuffApiClient $client,
        SlotService $slotService,
        QuotaService $quotaService
    ) {
        $this->client = $client;
        $this->slotService = $slotService;
        $this->quotaService = $quotaService;
    }

    /**
     * 获取一个可用账号
     *
     * 对候选账号行加锁（lockForUpdate）防止并发重复选取，并按优先级/调用次数排序，
     * 同时做配额预检。
     *
     * @param array       $excludeIds 需要排除的账号 ID
     * @param string|null $modelId    可选，指定模型时校验配额
     * @return Account|null 可用账号，无则返回 null
     */
    public function getAvailableAccount(array $excludeIds = [], ?string $modelId = null): ?Account
    {
        $query = Account::where('status', Account::STATUS_ACTIVE);
        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        $candidates = $query->orderBy('priority', 'desc')
            ->orderBy('call_count', 'asc')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        foreach ($candidates as $account) {
            if ($modelId && !$this->quotaService->hasQuota($account, $modelId)) {
                continue;
            }
            return $account;
        }

        return null;
    }

    /**
     * 更新账号最后使用时间与调用次数
     */
    public function updateLastUsed(Account $account): void
    {
        Account::where('id', $account->id)->update([
            'last_used_at' => now()->format('Y-m-d H:i:s'),
            'call_count'   => DB::raw('call_count + 1'),
        ]);
    }

    /**
     * 标记账号认证失效（token 无效），并清空槽位
     *
     * @param string|null $reason 失效原因
     */
    public function markAuthFailed(Account $account, ?string $reason = null): void
    {
        $account->update([
            'status'           => Account::STATUS_AUTH_FAILED,
            'slot_instance_id' => null,
            'slot_expires_at'  => null,
        ]);

        Log::warning('[Freebuffproxy] 账号登录失效（token 无效），需重新授权', [
            'account_id' => $account->id,
            'name'       => $account->name,
            'reason'     => $reason,
        ]);
    }

    /**
     * 账号重新授权成功，恢复启用状态
     */
    public function markAuthRecovered(Account $account): void
    {
        $account->update(['status' => Account::STATUS_ACTIVE]);

        Log::info('[Freebuffproxy] 账号重新授权成功，恢复启用', [
            'account_id' => $account->id,
            'name'       => $account->name,
        ]);
    }

    /**
     * 测试账号连通性
     *
     * @return array 测试结果（success、message、data）
     */
    public function testAccount(Account $account): array
    {
        try {
            $status = $this->client->getSessionStatus($account->token);

            if ((int) $account->status === Account::STATUS_AUTH_FAILED) {
                $this->markAuthRecovered($account);
            }

            return [
                'success' => true,
                'message' => '账号连通性测试成功',
                'data'    => [
                    'tier'  => $status['accessTier'] ?? null,
                    'quota' => $status['rateLimitsByModel'] ?? [],
                ],
            ];
        } catch (FreebuffApiException $e) {
            if ($e->isAuthError()) {
                $this->markAuthFailed($account, $e->getMessage());
            }
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => '测试失败：' . $e->getMessage(),
            ];
        }
    }

    /**
     * 获取账号状态统计
     *
     * @return array 各状态账号数量
     */
    public function getStatusStatistics(): array
    {
        return [
            'active'      => Account::where('status', Account::STATUS_ACTIVE)->count(),
            'disabled'    => Account::where('status', Account::STATUS_DISABLED)->count(),
            'auth_failed' => Account::where('status', Account::STATUS_AUTH_FAILED)->count(),
            'total'       => Account::count(),
        ];
    }
}
