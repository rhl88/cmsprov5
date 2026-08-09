<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * 槽位（会话实例）管理服务
 *
 * 负责账号槽位的获取、校验、释放，以及与上游会话的建立/接管逻辑。
 */
class SlotService
{
    protected FreebuffApiClient $client;

    public function __construct(FreebuffApiClient $client)
    {
        $this->client = $client;
    }

    /**
     * 判断账号是否持有有效槽位
     *
     * @return bool 存在未过期的槽位实例
     */
    public function hasValidSlot(Account $account): bool
    {
        if (!$account->slot_instance_id || !$account->slot_expires_at) {
            return false;
        }
        return strtotime((string) $account->slot_expires_at) > time();
    }

    /**
     * 判断账号槽位是否已过期
     *
     * @return bool 槽位已过期或不存在
     */
    public function slotExpired(Account $account): bool
    {
        if (!$account->slot_expires_at) {
            return true;
        }
        return strtotime((string) $account->slot_expires_at) <= time();
    }

    /**
     * 获取或创建账号的实例 ID
     *
     * @return string 实例 ID
     */
    public function getOrCreateInstanceId(Account $account): string
    {
        if ($account->slot_instance_id) {
            return $account->slot_instance_id;
        }
        $instanceId = (string) Str::uuid();
        $account->update(['slot_instance_id' => $instanceId]);
        return $instanceId;
    }

    /**
     * 获取账号槽位（建立会话）
     *
     * 已有有效槽位直接复用（并刷新到期时间，模拟心跳续期）；否则向上游建立会话，槽位被占时尝试接管。
     *
     * @return array|null 成功返回 instance_id、expires_at 与 is_new（是否新建会话），失败返回 null
     */
    public function acquire(Account $account, string $model): ?array
    {
        // 复用有效槽位（刷新到期时间，模拟心跳续期）
        if ($this->hasValidSlot($account)) {
            $newExpiry = $this->defaultExpiry();
            $account->update(['slot_expires_at' => $newExpiry]);
            return [
                'instance_id' => $account->slot_instance_id,
                'expires_at'  => $newExpiry,
                'is_new'      => false,
            ];
        }

        $instanceId = $this->getOrCreateInstanceId($account);

        try {
            $result = $this->client->startSession($account->token, $model, $instanceId);

            if (($result['status'] ?? '') === 'active') {
                $expiresAt = $result['expiresAt'] ?? null;
                $this->persistSlot($account, $instanceId, $expiresAt);
                return [
                    'instance_id' => $instanceId,
                    'expires_at'  => $expiresAt ?: $this->defaultExpiry(),
                    'is_new'      => true,
                ];
            }

            if (($result['status'] ?? '') === 'premium_slot_taken' && !empty($result['currentInstanceId'])) {
                Log::info('[Freebuffproxy] 槽位被占，尝试接管', [
                    'account_id' => $account->id,
                    'name'       => $account->name,
                    'current'    => $result['currentInstanceId'],
                ]);
                $takeover = $this->client->startSession($account->token, $model, $instanceId, $result['currentInstanceId']);
                if (($takeover['status'] ?? '') === 'active') {
                    $expiresAt = $takeover['expiresAt'] ?? null;
                    $this->persistSlot($account, $instanceId, $expiresAt);
                    return [
                        'instance_id' => $instanceId,
                        'expires_at'  => $expiresAt ?: $this->defaultExpiry(),
                        'is_new'      => true,
                    ];
                }
            }

            Log::warning('[Freebuffproxy] 建立槽位失败', [
                'account_id' => $account->id,
                'name'       => $account->name,
                'status'     => $result['status'] ?? 'unknown',
            ]);
            return null;
        } catch (FreebuffApiException $e) {
            Log::warning('[Freebuffproxy] 建立槽位异常', [
                'account_id' => $account->id,
                'name'       => $account->name,
                'error'      => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * 释放账号槽位
     *
     * 仅当上游释放成功时才清空本地槽位记录；释放失败则保留，避免误删仍被占用的槽位。
     */
    public function release(Account $account): void
    {
        if (!$account->slot_instance_id) {
            return;
        }

        $released = $this->client->releaseSession($account->token, $account->slot_instance_id);

        if ($released) {
            $account->update([
                'slot_instance_id' => null,
                'slot_created_at'  => null,
                'slot_expires_at'  => null,
            ]);
        } else {
            Log::warning('[Freebuffproxy] 释放槽位失败，保留本地槽位记录', [
                'account_id'  => $account->id,
                'name'        => $account->name,
                'instance_id' => $account->slot_instance_id,
            ]);
        }
    }

    protected function persistSlot(Account $account, string $instanceId, ?string $expiresAt): void
    {
        $account->update([
            'slot_instance_id' => $instanceId,
            'slot_created_at'  => now()->format('Y-m-d H:i:s'),
            'slot_expires_at'  => $this->normalizeExpiry($expiresAt),
        ]);
    }

    /**
     * 规范化上游返回的到期时间
     *
     * 上游 startSession 返回的 expiresAt 为 ISO 8601 格式（如 2026-08-09T11:32:41.556Z），
     * MySQL datetime 列不接受该格式，需统一转为 Y-m-d H:i:s。
     *
     * @param string|null $expiresAt 上游返回的到期时间（ISO 8601 或 Y-m-d H:i:s）
     * @return string 规范化后的到期时间
     */
    protected function normalizeExpiry(?string $expiresAt): string
    {
        if ($expiresAt === null || $expiresAt === '') {
            return $this->defaultExpiry();
        }

        try {
            return \Carbon\Carbon::parse($expiresAt)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            Log::warning('[Freebuffproxy] 槽位到期时间解析失败，使用默认到期时间', [
                'expires_at' => $expiresAt,
                'error'      => $e->getMessage(),
            ]);
            return $this->defaultExpiry();
        }
    }

    protected function defaultExpiry(): string
    {
        $hours = (int) config('apps.cmspro.freebuffproxy.slot_rotate_hours', 1);
        return now()->addHours($hours)->format('Y-m-d H:i:s');
    }
}
