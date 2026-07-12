<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\AuthApp;
use App\Apps\Unilogin\Models\AuthorizationCode;
use App\Models\User;
use Illuminate\Support\Str;

class OpenPlatformService
{
    public function authorize(int $userId, string $appCode, string $redirectUri, ?string $scope = null, ?string $nonce = null): string
    {
        $app = AuthApp::where('app_code', $appCode)->where('status', 1)->first();
        if (!$app) {
            throw new \RuntimeException('应用不存在或未启用');
        }

        $redirectUris = $app->redirect_uris ?? [];
        if (!in_array($redirectUri, $redirectUris)) {
            throw new \RuntimeException('回调地址不在允许列表中');
        }

        $code = Str::random(64);

        AuthorizationCode::create([
            'code' => $code,
            'user_id' => $userId,
            'app_id' => $app->id,
            'redirect_uri' => $redirectUri,
            'scope' => $scope,
            'nonce' => $nonce,
            'expires_at' => now()->addSeconds(config('unilogin.authorization_code_ttl', 600)),
        ]);

        return $code;
    }

    public function token(string $code, string $appCode, string $appSecret, string $redirectUri): array
    {
        $authCode = AuthorizationCode::where('code', $code)
            ->where('used', 0)
            ->first();

        if (!$authCode || $authCode->isExpired()) {
            throw new \RuntimeException('授权码无效或已过期');
        }

        $app = AuthApp::where('app_code', $appCode)->where('status', 1)->first();
        if (!$app) {
            throw new \RuntimeException('应用不存在');
        }

        if ($app->app_secret !== $appSecret) {
            throw new \RuntimeException('应用密钥错误');
        }

        if ($authCode->app_id !== $app->id) {
            throw new \RuntimeException('授权码与应用不匹配');
        }

        if ($authCode->redirect_uri !== $redirectUri) {
            throw new \RuntimeException('回调地址不匹配');
        }

        $authCode->markUsed();

        $user = User::find($authCode->user_id);
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $accessToken = $this->generateJwtToken($user, $app, $authCode->scope);
        $refreshToken = Str::random(64);

        return [
            'access_token' => $accessToken,
            'token_type' => 'Bearer',
            'expires_in' => $app->access_token_ttl,
            'refresh_token' => $refreshToken,
            'scope' => $authCode->scope,
        ];
    }

    public function userinfo(string $accessToken): array
    {
        $payload = $this->decodeJwtToken($accessToken);
        if (!$payload) {
            throw new \RuntimeException('无效的访问令牌');
        }

        $user = User::find($payload['sub'] ?? 0);
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        return [
            'sub' => (string) $user->id,
            'name' => $user->username ?? $user->nickname ?? '',
            'email' => $user->email ?? '',
            'avatar' => $user->avatar ?? '',
        ];
    }

    public function registerApp(array $data): AuthApp
    {
        $data['app_secret'] = Str::random(64);
        $data['redirect_uris'] = $data['redirect_uris'] ?? [];
        return AuthApp::create($data);
    }

    public function resetSecret(int $appId): string
    {
        $app = AuthApp::findOrFail($appId);
        $newSecret = Str::random(64);
        $app->app_secret = $newSecret;
        $app->save();
        return $newSecret;
    }

    protected function generateJwtToken(User $user, AuthApp $app, ?string $scope): string
    {
        $header = static::base64urlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = static::base64urlEncode(json_encode([
            'iss' => url('/'),
            'sub' => (string) $user->id,
            'aud' => $app->app_code,
            'exp' => time() + $app->access_token_ttl,
            'iat' => time(),
            'scope' => $scope,
        ]));

        $signature = static::base64urlEncode(
            hash_hmac('sha256', "{$header}.{$payload}", config('app.key'), true)
        );

        return "{$header}.{$payload}.{$signature}";
    }

    protected function decodeJwtToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = json_decode(static::base64urlDecode($parts[1]), true);

        $expectedSignature = static::base64urlEncode(
            hash_hmac('sha256', "{$parts[0]}.{$parts[1]}", config('app.key'), true)
        );
        if (!hash_equals($expectedSignature, $parts[2])) {
            return null;
        }

        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    protected static function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected static function base64urlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }
}
