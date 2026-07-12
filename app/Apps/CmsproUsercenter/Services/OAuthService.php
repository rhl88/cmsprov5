<?php

namespace App\Apps\CmsproUsercenter\Services;

use App\Apps\CmsproUsercenter\Models\MasterApp;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class OAuthService
{
    protected CryptoService $crypto;

    public function __construct(CryptoService $crypto)
    {
        $this->crypto = $crypto;
    }

    /**
     * 验证从站应用凭证
     */
    public function validateClient(string $appId, string $appSecret): ?MasterApp
    {
        $client = MasterApp::where('app_id', $appId)
            ->where('status', 1)
            ->first();

        if (!$client) {
            return null;
        }

        try {
            $decryptedSecret = $client->getDecryptedSecret();
            if (!hash_equals($decryptedSecret, $appSecret)) {
                return null;
            }
        } catch (\Throwable $e) {
            return null;
        }

        return $client;
    }

    /**
     * 创建授权码
     */
    public function createAuthCode(int $userId, string $appId, string $redirectUri, string $scope): string
    {
        $code = $this->crypto->generateAuthCode();
        $expiresAt = now()->addSeconds(config('apps.cmspro.usercenter.oauth.auth_code_ttl', 300));

        Cache::put('usercenter:auth_code:' . $code, [
            'user_id' => $userId,
            'app_id' => $appId,
            'redirect_uri' => $redirectUri,
            'scope' => $scope,
            'expires_at' => $expiresAt->toDateTimeString(),
        ], $expiresAt);

        return $code;
    }

    /**
     * 使用授权码换取令牌
     */
    public function exchangeAuthCode(string $code, string $appId, string $appSecret, string $redirectUri): array
    {
        $cacheKey = 'usercenter:auth_code:' . $code;
        $codeData = Cache::get($cacheKey);

        if (!$codeData) {
            return ['error' => 'invalid_code', 'message' => '授权码无效或已过期'];
        }

        // 授权码一次性使用
        Cache::forget($cacheKey);

        // 验证应用和回调地址
        if ($codeData['app_id'] !== $appId) {
            return ['error' => 'invalid_client', 'message' => '应用ID不匹配'];
        }

        $client = $this->validateClient($appId, $appSecret);
        if (!$client) {
            return ['error' => 'invalid_client', 'message' => '应用凭证无效'];
        }

        if ($codeData['redirect_uri'] !== $redirectUri) {
            return ['error' => 'invalid_redirect', 'message' => '回调地址不匹配'];
        }

        // 检查授权码是否过期
        if (now()->isAfter($codeData['expires_at'])) {
            return ['error' => 'expired_code', 'message' => '授权码已过期'];
        }

        // 生成令牌
        return $this->generateTokens($codeData['user_id'], $appId, $codeData['scope']);
    }

    /**
     * 生成 access_token 和 refresh_token
     */
    public function generateTokens(int $userId, string $appId, string $scope): array
    {
        $accessToken = $this->crypto->generateAccessToken();
        $refreshToken = $this->crypto->generateRefreshToken();
        $accessTtl = config('apps.cmspro.usercenter.oauth.access_token_ttl', 7200);
        $refreshTtl = config('apps.cmspro.usercenter.oauth.refresh_token_ttl', 2592000);

        // 存储 access_token
        Cache::put('usercenter:access_token:' . $accessToken, [
            'user_id' => $userId,
            'app_id' => $appId,
            'scope' => $scope,
        ], now()->addSeconds($accessTtl));

        // 存储 refresh_token
        Cache::put('usercenter:refresh_token:' . $refreshToken, [
            'user_id' => $userId,
            'app_id' => $appId,
            'scope' => $scope,
        ], now()->addSeconds($refreshTtl));

        return [
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => $accessTtl,
            'refresh_token' => $refreshToken,
            'scope' => $scope,
        ];
    }

    /**
     * 验证 access_token 并返回关联数据
     */
    public function validateAccessToken(string $token): ?array
    {
        return Cache::get('usercenter:access_token:' . $token);
    }

    /**
     * 使用 refresh_token 刷新令牌
     */
    public function refreshAccessToken(string $refreshToken, string $appId, string $appSecret): array
    {
        $client = $this->validateClient($appId, $appSecret);
        if (!$client) {
            return ['error' => 'invalid_client', 'message' => '应用凭证无效'];
        }

        $tokenData = Cache::get('usercenter:refresh_token:' . $refreshToken);
        if (!$tokenData) {
            return ['error' => 'invalid_token', 'message' => '刷新令牌无效或已过期'];
        }

        if ($tokenData['app_id'] !== $appId) {
            return ['error' => 'invalid_token', 'message' => '令牌与应用不匹配'];
        }

        // 废弃旧 refresh_token
        Cache::forget('usercenter:refresh_token:' . $refreshToken);

        return $this->generateTokens($tokenData['user_id'], $appId, $tokenData['scope']);
    }

    /**
     * 获取用户信息
     */
    public function getUserInfo(int $userId): ?array
    {
        $user = User::find($userId);
        if (!$user) {
            return null;
        }

        return [
            'id' => $user->id,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'nickname' => $user->nickname,
            'avatar' => $user->avatar,
            'gender' => $user->gender instanceof \BackedEnum ? $user->gender->value : $user->gender,
            'status' => $user->status instanceof \BackedEnum ? $user->status->value : $user->status,
        ];
    }

    /**
     * 获取用户积分数据
     */
    public function getUserPointsData(int $userId, int $sinceId = 0): ?array
    {
        if (!class_exists(\App\Apps\Points\Models\Account::class)) {
            return null;
        }

        $account = \App\Apps\Points\Models\Account::where('user_id', $userId)->first();
        if (!$account) {
            return ['accounts' => [], 'types' => [], 'transactions' => [], 'last_transaction_id' => 0];
        }

        $balances = $account->getBalances();
        $accounts = [];
        foreach ($balances as $b) {
            $accounts['score_' . $b['code']] = $b['balance'];
        }

        $types = \App\Apps\Points\Models\PointsType::where('status', 1)
            ->orderBy('sort')
            ->get(['id', 'name', 'code', 'unit'])
            ->toArray();

        $query = \App\Apps\Points\Models\Transaction::where('user_id', $userId);
        if ($sinceId > 0) {
            $query->where('id', '>', $sinceId);
        }
        $transactions = $query->orderBy('id', 'asc')
            ->limit(config('apps.cmspro.usercenter.sync.batch_size', 100))
            ->get()
            ->toArray();

        $lastId = !empty($transactions) ? end($transactions)['id'] : $sinceId;

        return [
            'accounts' => $accounts,
            'types' => $types,
            'transactions' => $transactions,
            'last_transaction_id' => $lastId,
        ];
    }

    /**
     * 获取用户财务数据
     */
    public function getUserFinanceData(int $userId, int $sinceId = 0): ?array
    {
        if (!class_exists(\App\Apps\Finance\Models\Account::class)) {
            return null;
        }

        $account = \App\Apps\Finance\Models\Account::where('user_id', $userId)->first();
        if (!$account) {
            return ['accounts' => [], 'types' => [], 'transactions' => [], 'last_transaction_id' => 0];
        }

        $balances = $account->getBalances();
        $accounts = [];
        foreach ($balances as $b) {
            $accounts['balance_' . $b['code']] = $b['balance'];
        }

        $types = \App\Apps\Finance\Models\CurrencyType::where('status', 1)
            ->orderBy('sort')
            ->get(['id', 'name', 'code', 'symbol', 'precision'])
            ->toArray();

        $query = \App\Apps\Finance\Models\Transaction::where('user_id', $userId);
        if ($sinceId > 0) {
            $query->where('id', '>', $sinceId);
        }
        $transactions = $query->orderBy('id', 'asc')
            ->limit(config('apps.cmspro.usercenter.sync.batch_size', 100))
            ->get()
            ->toArray();

        $lastId = !empty($transactions) ? end($transactions)['id'] : $sinceId;

        return [
            'accounts' => $accounts,
            'types' => $types,
            'transactions' => $transactions,
            'last_transaction_id' => $lastId,
        ];
    }
}
