<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class FeishuAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://passport.feishu.cn/suite/passport/oauth/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://open.feishu.cn/open-apis/authen/v1/oidc/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://open.feishu.cn/open-apis/authen/v1/user_info';
    }

    protected function getDefaultScope(): string
    {
        return 'openid profile email';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $appAccessToken = $this->getAppAccessToken($clientId, $clientSecret);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer ' . $appAccessToken,
        ])->post($this->getTokenEndpoint(), [
            'grant_type' => 'authorization_code',
            'code' => $code,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Feishu token exchange failed: ' . $response->body());
        }

        $result = $response->json();

        if (isset($result['code']) && $result['code'] !== 0) {
            throw new \RuntimeException('Feishu token exchange error (' . $result['code'] . '): ' . ($result['msg'] ?? ''));
        }

        return $result['data'] ?? $result;
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
        ])->get($this->getUserInfoEndpoint());

        if (!$response->successful()) {
            throw new \RuntimeException('Feishu user info fetch failed: ' . $response->body());
        }

        $result = $response->json();

        if (isset($result['code']) && $result['code'] !== 0) {
            throw new \RuntimeException('Feishu user info error (' . $result['code'] . '): ' . ($result['msg'] ?? ''));
        }

        $data = $result['data'] ?? $result;

        return [
            'id' => $data['open_id'] ?? $data['user_id'] ?? '',
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['avatar_url'] ?? $data['avatar'] ?? '',
            'openId' => $data['open_id'] ?? null,
            'unionId' => $data['union_id'] ?? null,
            'raw' => $data,
        ];
    }

    private function getAppAccessToken(string $clientId, string $clientSecret): string
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post('https://open.feishu.cn/open-apis/auth/v3/app_access_token/internal', [
            'app_id' => $clientId,
            'app_secret' => $clientSecret,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Feishu app token fetch failed: ' . $response->body());
        }

        $result = $response->json();

        if (isset($result['code']) && $result['code'] !== 0) {
            throw new \RuntimeException('Feishu app token error (' . $result['code'] . '): ' . ($result['msg'] ?? ''));
        }

        return $result['app_access_token'] ?? '';
    }
}
