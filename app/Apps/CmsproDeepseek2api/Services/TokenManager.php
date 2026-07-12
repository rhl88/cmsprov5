<?php

namespace App\Apps\CmsproDeepseek2api\Services;

use App\Apps\CmsproDeepseek2api\Models\Token;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Token 生命周期管理
 *
 * 负责 DeepSeek userToken 的加载、有效性校验、自动刷新与失效标记。
 * 通过数据库悲观锁避免并发场景下重复登录。
 */
class TokenManager
{
    protected string $account;
    protected int $bufferMinutes;

    public function __construct()
    {
        $this->account = (string) $this->getConfig('username', '');
        $this->bufferMinutes = (int) $this->getConfig('token_expire_buffer', 30);
    }

    /**
     * 获取可用 token，过期或无效则自动刷新登录
     */
    public function getValidToken(LoginManager $loginManager): string
    {
        if (empty($this->account)) {
            throw new \RuntimeException('DeepSeek 账号未配置，请先在配置页填写 username');
        }

        // 加锁避免并发请求重复登录
        $token = $this->loadValidToken();

        if ($token && $this->isTokenValid($token)) {
            $this->updateLastUsed($token->id);
            return $token->token;
        }

        // 标记旧 token 失效，避免后续请求继续命中
        if ($token) {
            $this->markInvalid($token->id);
        }

        return $this->refreshToken($loginManager);
    }

    /**
     * 强制刷新 token（用于"测试连接"等场景）
     */
    public function refreshToken(LoginManager $loginManager): string
    {
        $username = $this->getConfig('username', '');
        $password = $this->getConfig('password', '');
        $captcha = $this->getConfig('captcha_code', '');

        if (empty($username) || empty($password)) {
            throw new \RuntimeException('DeepSeek 账号或密码未配置');
        }

        $result = $loginManager->login($username, $password, $captcha ?: null);
        $this->saveToken($result['token'], $result['expires_at']);

        return $result['token'];
    }

    /**
     * 从数据库加载有效的 token（加锁避免并发）
     */
    protected function loadValidToken(): ?Token
    {
        if (empty($this->account)) {
            return null;
        }

        return Token::where('account', $this->account)
            ->where('is_valid', 1)
            ->orderBy('create_time', 'desc')
            ->lockForUpdate()
            ->first();
    }

    /**
     * 校验 token 是否在有效期内
     */
    protected function isTokenValid(?Token $token): bool
    {
        if (!$token || empty($token->token)) {
            return false;
        }

        if ($token->expires_at) {
            $bufferTime = now()->addMinutes($this->bufferMinutes);
            if ($token->expires_at->lessThan($bufferTime)) {
                Log::info('DeepSeek2API Token 即将过期，准备刷新', [
                    'account' => $this->account,
                    'expires_at' => $token->expires_at->format('Y-m-d H:i:s'),
                ]);
                return false;
            }
        }

        return true;
    }

    /**
     * 保存新 token
     */
    protected function saveToken(string $token, ?string $expiresAt): void
    {
        if (empty($this->account)) {
            return;
        }

        DB::transaction(function () use ($token, $expiresAt) {
            // 旧 token 标记失效，避免历史记录污染
            Token::where('account', $this->account)
                ->where('is_valid', 1)
                ->update(['is_valid' => 0]);

            Token::create([
                'account' => $this->account,
                'token' => $token,
                'expires_at' => $expiresAt,
                'is_valid' => 1,
                'last_used_at' => now(),
            ]);
        });

        Log::info('DeepSeek2API Token 已保存', [
            'account' => $this->account,
            'expires_at' => $expiresAt,
        ]);
    }

    /**
     * 更新 token 最后使用时间
     */
    public function updateLastUsed(int $tokenId): void
    {
        try {
            Token::where('id', $tokenId)->update(['last_used_at' => now()]);
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 更新 last_used_at 失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 标记指定 token 失效
     */
    public function markInvalid(int $tokenId): void
    {
        try {
            Token::where('id', $tokenId)->update(['is_valid' => 0]);
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 标记 token 失效失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 标记当前账号所有 token 为无效
     */
    public function invalidateAll(): void
    {
        if (empty($this->account)) {
            return;
        }

        Token::where('account', $this->account)->update(['is_valid' => 0]);

        Log::info('DeepSeek2API Token 已全部标记为无效', ['account' => $this->account]);
    }

    /**
     * 读取配置项，自动解密 password / api_key
     */
    protected function getConfig(string $name, mixed $default = null): mixed
    {
        try {
            $item = ConfigItem::where('code', 'app_cmspro_deepseek2api_' . $name)->first();
            $value = $item ? $item->value : $default;

            // password 字段存储时已加密，读取时自动解密
            if ($name === 'password' && !empty($value)) {
                try {
                    $value = \Illuminate\Support\Facades\Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    // 已是明文或解密失败，保持原值
                }
            }

            return $value;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
