<?php

namespace App\Apps\CmsproUsercenter\Services;

use App\Apps\CmsproUsercenter\Models\MasterApp;
use App\Apps\CmsproUsercenter\Models\SyncLog;
use App\Apps\CmsproUsercenter\Models\SyncRecord;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SyncService
{
    protected CryptoService $crypto;

    public function __construct(CryptoService $crypto)
    {
        $this->crypto = $crypto;
    }

    // ========== 主站模式方法 ==========

    /**
     * 推送数据变动到所有启用的从站
     */
    public function pushToSlaves(string $dataType, string $dataId, array $payload): void
    {
        $slaves = MasterApp::where('status', 1)->get();

        foreach ($slaves as $slave) {
            $this->pushToSlave($slave, $dataType, $dataId, $payload);
        }
    }

    /**
     * 推送数据到指定从站
     */
    public function pushToSlave(MasterApp $slave, string $dataType, string $dataId, array $payload): void
    {
        if (empty($slave->sync_callback_url)) {
            return;
        }

        // 检查同步类型配置
        $syncTypes = $this->getConfigValue('sync_types', 'all');
        if (!$this->isDataTypeAllowed($dataType, $syncTypes)) {
            return;
        }

        $timestamp = now()->toDateTimeString();
        $payloadJson = json_encode($payload);
        $secret = $slave->getDecryptedSecret();
        $signature = $this->crypto->sign($payloadJson, $timestamp, $secret);

        $syncLog = SyncLog::create([
            'direction' => 'push',
            'target_url' => $slave->sync_callback_url,
            'data_type' => $dataType,
            'data_id' => $dataId,
            'payload' => $payload,
            'status' => SyncLog::STATUS_PENDING,
        ]);

        try {
            $response = Http::timeout(config('apps.cmspro.usercenter.webhook.timeout', 10))
                ->post($slave->sync_callback_url, [
                    'event' => $dataType . '.changed',
                    'data_type' => $dataType,
                    'data_id' => $dataId,
                    'payload' => $payload,
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                ]);

            if ($response->successful()) {
                $syncLog->markSuccess();
                $slave->update(['last_sync_at' => now()]);
            } else {
                $syncLog->markFailed('HTTP ' . $response->status() . ': ' . $response->body());
            }
        } catch (\Throwable $e) {
            $syncLog->markFailed($e->getMessage());
            Log::error('用户中心Webhook推送失败', [
                'slave' => $slave->app_name,
                'data_type' => $dataType,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 重试失败的推送
     */
    public function retryFailedPushes(): int
    {
        $maxRetry = (int) $this->getConfigValue('webhook_retry', '3');
        $failedLogs = SyncLog::where('direction', 'push')
            ->where('status', SyncLog::STATUS_FAILED)
            ->where('retry_count', '<', $maxRetry)
            ->get();

        $retried = 0;
        foreach ($failedLogs as $log) {
            $payload = is_array($log->payload) ? $log->payload : json_decode($log->payload, true);
            if (!$payload) {
                continue;
            }

            try {
                $response = Http::timeout(config('apps.cmspro.usercenter.webhook.timeout', 10))
                    ->post($log->target_url, $payload);

                if ($response->successful()) {
                    $log->markSuccess();
                    $retried++;
                } else {
                    $log->markFailed('HTTP ' . $response->status() . ': ' . $response->body());
                }
            } catch (\Throwable $e) {
                $log->markFailed($e->getMessage());
            }
        }

        return $retried;
    }

    // ========== 从站模式方法 ==========

    /**
     * 验证接收到的Webhook签名
     */
    public function verifyIncomingSignature(array $request): bool
    {
        $secret = $this->getConfigValue('master_app_secret', '');
        if (empty($secret)) {
            return false;
        }

        $payload = json_encode($request['payload'] ?? []);
        $timestamp = $request['timestamp'] ?? '';
        $signature = $request['signature'] ?? '';

        if (!$this->crypto->verifyTimestamp($timestamp)) {
            return false;
        }

        return $this->crypto->verifySignature($payload, $timestamp, $signature, $secret);
    }

    /**
     * 处理接收到的同步数据
     */
    public function handleIncomingSync(array $data): array
    {
        $dataType = $data['data_type'] ?? '';
        $payload = $data['payload'] ?? [];

        try {
            switch ($dataType) {
                case 'user':
                    $this->syncUserData($payload);
                    break;
                case 'points_type':
                    $this->syncPointsType($payload);
                    break;
                case 'points_account':
                    $this->syncPointsAccount($payload);
                    break;
                case 'points_transaction':
                    $this->syncPointsTransaction($payload);
                    break;
                case 'finance_currency_type':
                    $this->syncFinanceCurrencyType($payload);
                    break;
                case 'finance_account':
                    $this->syncFinanceAccount($payload);
                    break;
                case 'finance_transaction':
                    $this->syncFinanceTransaction($payload);
                    break;
                default:
                    return ['success' => false, 'message' => '未知的数据类型: ' . $dataType];
            }

            return ['success' => true];
        } catch (\Throwable $e) {
            Log::error('用户中心同步数据处理失败', [
                'data_type' => $dataType,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 同步用户数据到本地
     */
    protected function syncUserData(array $payload): void
    {
        $masterUserId = $payload['id'] ?? null;
        if (!$masterUserId) {
            return;
        }

        $localUser = User::where('usercenter_master_id', $masterUserId)->first();

        if ($localUser) {
            $localUser->update([
                'username' => $payload['username'] ?? $localUser->username,
                'email' => $payload['email'] ?? $localUser->email,
                'phone' => $payload['phone'] ?? $localUser->phone,
                'nickname' => $payload['nickname'] ?? $localUser->nickname,
                'avatar' => $payload['avatar'] ?? $localUser->avatar,
                'status' => $payload['status'] ?? $localUser->status,
            ]);
        } else {
            User::create([
                'usercenter_master_id' => $masterUserId,
                'username' => $payload['username'] ?? 'uc_' . $masterUserId,
                'email' => $payload['email'] ?? '',
                'phone' => $payload['phone'] ?? '',
                'password' => bcrypt(bin2hex(random_bytes(16))),
                'nickname' => $payload['nickname'] ?? $payload['username'] ?? '',
                'avatar' => $payload['avatar'] ?? '',
                'status' => $payload['status'] ?? 1,
            ]);
        }
    }

    /**
     * 同步积分类型
     */
    protected function syncPointsType(array $payload): void
    {
        if (!class_exists(\App\Apps\Points\Models\PointsType::class)) {
            return;
        }

        \App\Apps\Points\Models\PointsType::updateOrCreate(
            ['id' => $payload['id']],
            [
                'name' => $payload['name'],
                'code' => $payload['code'],
                'unit' => $payload['unit'] ?? '',
                'sort' => $payload['sort'] ?? 0,
                'status' => $payload['status'] ?? 1,
            ]
        );
    }

    /**
     * 同步积分账户
     */
    protected function syncPointsAccount(array $payload): void
    {
        if (!class_exists(\App\Apps\Points\Models\Account::class)) {
            return;
        }

        $localUser = User::where('usercenter_master_id', $payload['user_id'])->first();
        if (!$localUser) {
            return;
        }

        $account = \App\Apps\Points\Models\Account::firstOrCreate(
            ['user_id' => $localUser->id],
            ['status' => 1]
        );

        foreach ($payload['balances'] ?? [] as $code => $balance) {
            $column = 'score_' . $code;
            if (Schema::hasColumn('app_points_accounts', $column)) {
                $account->$column = $balance;
            }
        }
        $account->save();
    }

    /**
     * 同步积分流水
     */
    protected function syncPointsTransaction(array $payload): void
    {
        if (!class_exists(\App\Apps\Points\Models\Transaction::class)) {
            return;
        }

        if (\App\Apps\Points\Models\Transaction::where('id', $payload['id'])->exists()) {
            return;
        }

        $localUser = User::where('usercenter_master_id', $payload['user_id'])->first();
        if (!$localUser) {
            return;
        }

        \App\Apps\Points\Models\Transaction::create([
            'id' => $payload['id'],
            'user_id' => $localUser->id,
            'points_type_id' => $payload['points_type_id'],
            'amount' => $payload['amount'],
            'balance_before' => $payload['balance_before'],
            'balance_after' => $payload['balance_after'],
            'change_type' => $payload['change_type'],
            'source' => $payload['source'] ?? 'usercenter_sync',
            'source_id' => $payload['source_id'] ?? '',
            'description' => $payload['description'] ?? '',
        ]);
    }

    /**
     * 同步资金类型
     */
    protected function syncFinanceCurrencyType(array $payload): void
    {
        if (!class_exists(\App\Apps\Finance\Models\CurrencyType::class)) {
            return;
        }

        \App\Apps\Finance\Models\CurrencyType::updateOrCreate(
            ['id' => $payload['id']],
            [
                'name' => $payload['name'],
                'code' => $payload['code'],
                'symbol' => $payload['symbol'] ?? '',
                'precision' => $payload['precision'] ?? 2,
                'sort' => $payload['sort'] ?? 0,
                'status' => $payload['status'] ?? 1,
            ]
        );
    }

    /**
     * 同步资金账户
     */
    protected function syncFinanceAccount(array $payload): void
    {
        if (!class_exists(\App\Apps\Finance\Models\Account::class)) {
            return;
        }

        $localUser = User::where('usercenter_master_id', $payload['user_id'])->first();
        if (!$localUser) {
            return;
        }

        $account = \App\Apps\Finance\Models\Account::firstOrCreate(
            ['user_id' => $localUser->id],
            ['status' => 1]
        );

        foreach ($payload['balances'] ?? [] as $code => $balance) {
            $column = 'balance_' . $code;
            if (Schema::hasColumn('app_finance_accounts', $column)) {
                $account->$column = $balance;
            }
        }
        $account->save();
    }

    /**
     * 同步资金流水
     */
    protected function syncFinanceTransaction(array $payload): void
    {
        if (!class_exists(\App\Apps\Finance\Models\Transaction::class)) {
            return;
        }

        if (\App\Apps\Finance\Models\Transaction::where('id', $payload['id'])->exists()) {
            return;
        }

        $localUser = User::where('usercenter_master_id', $payload['user_id'])->first();
        if (!$localUser) {
            return;
        }

        \App\Apps\Finance\Models\Transaction::create([
            'id' => $payload['id'],
            'user_id' => $localUser->id,
            'currency_type_id' => $payload['currency_type_id'],
            'amount' => $payload['amount'],
            'balance_before' => $payload['balance_before'],
            'balance_after' => $payload['balance_after'],
            'change_type' => $payload['change_type'],
            'source' => $payload['source'] ?? 'usercenter_sync',
            'source_id' => $payload['source_id'] ?? '',
            'description' => $payload['description'] ?? '',
        ]);
    }

    // ========== 从站拉取方法 ==========

    /**
     * 从主站拉取并同步用户全量数据
     */
    public function pullAndSyncUserData(string $accessToken, int $masterUserId): array
    {
        $masterUrl = $this->getConfigValue('master_url', '');
        if (empty($masterUrl)) {
            return ['success' => false, 'message' => '主站地址未配置'];
        }

        $results = ['user' => false, 'points' => false, 'finance' => false];

        // 1. 同步用户信息
        $userInfo = $this->fetchResource($masterUrl . '/usercenter/oauth/userinfo', $accessToken);
        if ($userInfo) {
            $this->syncUserData($userInfo);
            $results['user'] = true;
        }

        // 2. 同步积分数据
        $syncTypes = $this->getConfigValue('sync_types', 'all');
        if ($syncTypes === 'all' || $syncTypes === 'points_only') {
            $pointsData = $this->fetchResource($masterUrl . '/usercenter/oauth/points', $accessToken);
            if ($pointsData) {
                foreach ($pointsData['types'] ?? [] as $type) {
                    $this->syncPointsType($type);
                }
                if (isset($pointsData['accounts'])) {
                    $this->syncPointsAccount([
                        'user_id' => $masterUserId,
                        'balances' => $pointsData['accounts'],
                    ]);
                }
                foreach ($pointsData['transactions'] ?? [] as $tx) {
                    $this->syncPointsTransaction($tx);
                }
                $results['points'] = true;
            }
        }

        // 3. 同步财务数据
        if ($syncTypes === 'all' || $syncTypes === 'finance_only') {
            $financeData = $this->fetchResource($masterUrl . '/usercenter/oauth/finance', $accessToken);
            if ($financeData) {
                foreach ($financeData['types'] ?? [] as $type) {
                    $this->syncFinanceCurrencyType($type);
                }
                if (isset($financeData['accounts'])) {
                    $this->syncFinanceAccount([
                        'user_id' => $masterUserId,
                        'balances' => $financeData['accounts'],
                    ]);
                }
                foreach ($financeData['transactions'] ?? [] as $tx) {
                    $this->syncFinanceTransaction($tx);
                }
                $results['finance'] = true;
            }
        }

        return ['success' => true, 'results' => $results];
    }

    /**
     * 请求主站资源API
     */
    protected function fetchResource(string $url, string $accessToken): ?array
    {
        try {
            $response = Http::withToken($accessToken)
                ->timeout(config('apps.cmspro.usercenter.webhook.timeout', 10))
                ->get($url);

            if ($response->successful()) {
                return $response->json();
            }
        } catch (\Throwable $e) {
            Log::error('用户中心拉取主站数据失败', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    // ========== 通用方法 ==========

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_usercenter_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 检查数据类型是否在允许的同步范围内
     */
    protected function isDataTypeAllowed(string $dataType, string $syncTypes): bool
    {
        if ($syncTypes === 'all') {
            return true;
        }
        if ($syncTypes === 'points_only' && str_starts_with($dataType, 'points')) {
            return true;
        }
        if ($syncTypes === 'finance_only' && str_starts_with($dataType, 'finance')) {
            return true;
        }
        return $dataType === 'user';
    }

    /**
     * 测试主站连接
     */
    public function testConnection(): array
    {
        $masterUrl = $this->getConfigValue('master_url', '');
        $appId = $this->getConfigValue('master_app_id', '');
        $appSecret = $this->getConfigValue('master_app_secret', '');

        if (empty($masterUrl) || empty($appId) || empty($appSecret)) {
            return ['success' => false, 'message' => '请先完成主站配置'];
        }

        try {
            $response = Http::timeout(10)
                ->get(rtrim($masterUrl, '/') . '/usercenter/oauth/ping', [
                    'client_id' => $appId,
                    'client_secret' => $appSecret,
                ]);

            if ($response->successful()) {
                $data = $response->json();
                if (($data['role'] ?? '') === 'master') {
                    return ['success' => true, 'message' => '连接成功，主站角色验证通过'];
                }
                return ['success' => false, 'message' => '目标站点不是主站角色'];
            }

            return ['success' => false, 'message' => '连接失败：HTTP ' . $response->status()];
        } catch (\Throwable $e) {
            return ['success' => false, 'message' => '连接失败：' . $e->getMessage()];
        }
    }
}
