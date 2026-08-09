<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SlotService
{
    protected FreebuffApiClient $client;

    public function __construct(FreebuffApiClient $client)
    {
        $this->client = $client;
    }

    public function hasValidSlot(Account $account): bool
    {
        if (!$account->slot_instance_id || !$account->slot_expires_at) {
            return false;
        }
        return strtotime((string) $account->slot_expires_at) > time();
    }

    public function slotExpired(Account $account): bool
    {
        if (!$account->slot_expires_at) {
            return true;
        }
        return strtotime((string) $account->slot_expires_at) <= time();
    }

    public function getOrCreateInstanceId(Account $account): string
    {
        if ($account->slot_instance_id) {
            return $account->slot_instance_id;
        }
        $instanceId = (string) Str::uuid();
        $account->update(['slot_instance_id' => $instanceId]);
        return $instanceId;
    }

    public function acquire(Account $account, string $model): ?array
    {
        if ($this->hasValidSlot($account)) {
            return [
                'instance_id' => $account->slot_instance_id,
                'expires_at'  => (string) $account->slot_expires_at,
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

    public function release(Account $account): void
    {
        if (!$account->slot_instance_id) {
            return;
        }

        $this->client->releaseSession($account->token, $account->slot_instance_id);

        $account->update([
            'slot_instance_id' => null,
            'slot_created_at'  => null,
            'slot_expires_at'  => null,
        ]);
    }

    protected function persistSlot(Account $account, string $instanceId, ?string $expiresAt): void
    {
        $account->update([
            'slot_instance_id' => $instanceId,
            'slot_created_at'  => now()->format('Y-m-d H:i:s'),
            'slot_expires_at'  => $expiresAt ?: $this->defaultExpiry(),
        ]);
    }

    protected function defaultExpiry(): string
    {
        $hours = (int) config('apps.cmspro.freebuffproxy.slot_rotate_hours', 1);
        return now()->addHours($hours)->format('Y-m-d H:i:s');
    }
}
