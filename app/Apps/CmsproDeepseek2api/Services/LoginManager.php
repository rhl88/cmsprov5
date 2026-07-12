<?php

namespace App\Apps\CmsproDeepseek2api\Services;

use App\Models\ConfigItem;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * DeepSeek 模拟登录管理
 *
 * 通过账号密码调用 chat.deepseek.com 的登录接口，获取 userToken（JWT）。
 * 同时支持解析 JWT 过期时间，用于 TokenManager 提前刷新。
 */
class LoginManager
{
    protected string $baseUrl;
    protected string $loginEndpoint;
    protected string $userEndpoint;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = config('apps.cmspro.deepseek2api.base_url', 'https://chat.deepseek.com');
        $this->loginEndpoint = config('apps.cmspro.deepseek2api.login_endpoint', '/api/v0/users/login');
        $this->userEndpoint = config('apps.cmspro.deepseek2api.user_endpoint', '/api/v0/users/current');
        $this->timeout = (int) $this->getConfig('timeout', 60);
    }

    /**
     * 模拟登录获取 userToken
     *
     * DeepSeek 接口实际要求字段：
     *  - email 或 mobile（二选一，由账号格式自动判断）
     *  - password、device_id、os
     *
     * 注意：DeepSeek 不接受 username 字段，传错会触发 422 错误。
     *
     * @return array ['token' => string, 'expires_at' => string|null]
     */
    public function login(string $username, string $password, ?string $captcha = null): array
    {
        $client = $this->createClient();

        // 包含 @ 视为邮箱，否则视为手机号
        $accountField = str_contains($username, '@') ? 'email' : 'mobile';

        $payload = [
            $accountField => $username,
            'password' => $password,
            // DeepSeek 接口必填字段
            'device_id' => $this->getDeviceId($username),
            'os' => 'web',
        ];
        if ($captcha) {
            $payload['captcha_code'] = $captcha;
        }

        Log::info('DeepSeek2API 发起登录', [
            'username' => $username,
            'account_field' => $accountField,
            'endpoint' => $this->loginEndpoint,
            'device_id' => $payload['device_id'],
        ]);

        try {
            $response = $client->post($this->baseUrl . $this->loginEndpoint, [
                'json' => $payload,
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            // DeepSeek 真实响应路径：data.biz_data.user.token
            // 同时兼容历史/其他可能的字段命名
            $token = $data['data']['biz_data']['user']['token']
                ?? $data['data']['biz_data']['userToken']
                ?? $data['data']['biz_data']['token']
                ?? $data['data']['bizData']['user']['token']
                ?? $data['data']['bizData']['userToken']
                ?? $data['data']['userToken']
                ?? $data['data']['token']
                ?? $data['userToken']
                ?? $data['token']
                ?? null;

            if ($token) {
                $expiresAt = $this->parseExpiresAt($token);
                // DeepSeek userToken 是二进制令牌（非 JWT），无法解析过期时间
                // 设定默认有效期 24 小时，TokenManager 会在到期前自动刷新
                if ($expiresAt === null) {
                    $expiresAt = now()->addHours(24)->format('Y-m-d H:i:s');
                }
                Log::info('DeepSeek2API 登录成功', ['username' => $username, 'expires_at' => $expiresAt]);
                return [
                    'token' => $token,
                    'expires_at' => $expiresAt,
                ];
            }

            // 业务错误：DeepSeek 用 biz_code 表达业务状态，非 0 表示失败
            $bizCode = $data['data']['biz_code'] ?? $data['biz_code'] ?? null;
            $bizMsg = $data['data']['biz_msg'] ?? $data['biz_msg'] ?? null;
            if ($bizCode !== null && (int) $bizCode !== 0) {
                $friendly = $this->mapBizErrorMessage((string) $bizMsg, (int) $bizCode);
                Log::warning('DeepSeek2API 登录业务失败', [
                    'username' => $username,
                    'biz_code' => $bizCode,
                    'biz_msg' => $bizMsg,
                ]);
                throw new \RuntimeException($friendly, 401);
            }

            // 既没有 token，也没有 biz_code 业务错误，记录完整响应便于排查
            Log::warning('DeepSeek2API 登录响应异常', ['body' => substr($body, 0, 1000)]);
            $preview = substr($body, 0, 200);
            throw new \RuntimeException('登录失败：响应中未找到 userToken，原始响应：' . $preview);
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $body = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : '';
            Log::error('DeepSeek2API 登录请求失败', [
                'status' => $statusCode,
                'body' => substr($body, 0, 500),
            ]);

            if ($statusCode === 400 || $statusCode === 401) {
                throw new \RuntimeException('账号或密码错误', 401);
            }
            if ($statusCode === 422) {
                $errJson = json_decode($body, true);
                $msg = $this->formatValidationError($errJson['detail'] ?? null);
                throw new \RuntimeException('登录参数错误：' . $msg, 422);
            }
            if (str_contains($body, 'captcha') || str_contains($body, '验证码')) {
                throw new \RuntimeException('需要验证码，请在配置页填写验证码后重试', 403);
            }
            if ($statusCode === 429) {
                throw new \RuntimeException('登录过于频繁，请稍后再试', 429);
            }

            throw new \RuntimeException('登录失败：' . $e->getMessage(), $statusCode ?: 502);
        } catch (\RuntimeException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('DeepSeek2API 登录异常', ['error' => $e->getMessage()]);
            throw new \RuntimeException('登录异常：' . $e->getMessage(), 502);
        }
    }

    /**
     * 格式化 422 校验错误信息
     *
     * 兼容两种响应格式：
     *  - 字符串形式：{"detail": "用户名或密码错误"}
     *  - FastAPI 数组形式：{"detail": [{"loc": ["body","username"], "msg": "field required"}]}
     */
    protected function formatValidationError(mixed $detail): string
    {
        if (is_string($detail) && $detail !== '') {
            return $detail;
        }

        if (is_array($detail)) {
            $parts = [];
            foreach ($detail as $item) {
                if (!is_array($item)) {
                    $parts[] = (string) $item;
                    continue;
                }
                $loc = is_array($item['loc'] ?? null) ? implode('.', $item['loc']) : '';
                $msg = $item['msg'] ?? '';
                $parts[] = $loc !== '' ? $loc . ': ' . $msg : $msg;
            }
            return implode('; ', array_filter($parts, fn($v) => $v !== ''));
        }

        return '请求参数校验失败';
    }

    /**
     * 将 DeepSeek 业务错误码映射为用户可读的中文提示
     *
     * DeepSeek 业务响应示例：
     *   {"code":0,"msg":"","data":{"biz_code":2,"biz_msg":"PASSWORD_OR_USER_NAME_IS_WRONG","biz_data":null}}
     */
    protected function mapBizErrorMessage(string $bizMsg, int $bizCode): string
    {
        $msgLower = strtolower($bizMsg);
        return match (true) {
            str_contains($msgLower, 'password_or_user_name_is_wrong'),
            str_contains($msgLower, 'wrong_password'),
            str_contains($msgLower, 'user_not_found') => '账号或密码错误',
            str_contains($msgLower, 'account_banned'),
            str_contains($msgLower, 'banned') => '账号已被封禁，请联系 DeepSeek 官方',
            str_contains($msgLower, 'captcha') => '需要验证码，请在配置页填写验证码后重试',
            str_contains($msgLower, 'rate_limit'),
            str_contains($msgLower, 'too_many') => '登录过于频繁，请稍后再试',
            default => '登录失败：' . ($bizMsg !== '' ? $bizMsg : ('biz_code=' . $bizCode)),
        };
    }

    /**
     * 基于 username 生成稳定的 device_id
     *
     * 同一账号始终使用相同 device_id，避免触发设备风控。
     * 格式采用 UUID v4 形态以满足接口要求。
     */
    protected function getDeviceId(string $username): string
    {
        $hash = md5('deepseek2api:' . $username);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12)
        );
    }

    /**
     * 校验 token 是否仍有效
     */
    public function validateToken(string $token): bool
    {
        $client = new Client([
            'timeout' => $this->timeout,
            'verify' => $this->shouldVerifySsl(),
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
            ],
        ]);

        try {
            $response = $client->get($this->baseUrl . $this->userEndpoint);
            return $response->getStatusCode() === 200;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 是否启用 SSL 证书校验
     *
     * 生产环境必须开启；本地开发若遇 cURL error 60 可临时关闭。
     */
    protected function shouldVerifySsl(): bool
    {
        return (bool) (int) $this->getConfig('verify_ssl', 1);
    }

    /**
     * 从 JWT 中解析过期时间
     */
    protected function parseExpiresAt(string $token): ?string
    {
        try {
            $parts = explode('.', $token);
            if (count($parts) < 2) {
                return null;
            }

            $payload = json_decode($this->base64UrlDecode($parts[1]), true);
            if (isset($payload['exp'])) {
                return date('Y-m-d H:i:s', (int) $payload['exp']);
            }
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 解析 token 过期时间失败', ['error' => $e->getMessage()]);
        }

        return null;
    }

    protected function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * 创建登录用 HTTP 客户端（携带完整浏览器 headers）
     */
    protected function createClient(): Client
    {
        return new Client([
            'timeout' => $this->timeout,
            'verify' => $this->shouldVerifySsl(),
            'headers' => [
                'Content-Type' => 'application/json',
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
                'Accept' => 'application/json',
                'Origin' => $this->baseUrl,
                'Referer' => $this->baseUrl . '/',
                'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
                'Sec-Ch-Ua' => '"Google Chrome";v="125", "Chromium";v="125", "Not.A/Brand";v="24"',
                'Sec-Ch-Ua-Mobile' => '?0',
                'Sec-Ch-Ua-Platform' => '"Windows"',
                'Sec-Fetch-Dest' => 'empty',
                'Sec-Fetch-Mode' => 'cors',
                'Sec-Fetch-Site' => 'same-origin',
            ],
        ]);
    }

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
