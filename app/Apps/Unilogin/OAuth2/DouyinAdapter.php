<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class DouyinAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://open.douyin.com/platform/oauth/connect';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://open.douyin.com/oauth/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://open.douyin.com/oauth/userinfo';
    }

    protected function getDefaultScope(): string
    {
        return 'user_info';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->getTokenEndpoint(), [
            'client_key' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Douyin token exchange failed: ' . $response->body());
        }

        $result = $response->json();

        if (isset($result['data']['error_code']) && $result['data']['error_code'] !== 0) {
            throw new \RuntimeException('Douyin token exchange error: ' . ($result['data']['description'] ?? ''));
        }

        return $result['data'] ?? $result;
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $openId = $tokenResult['open_id'] ?? '';

        $response = Http::get($this->getUserInfoEndpoint(), [
            'access_token' => $accessToken,
            'open_id' => $openId,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Douyin user info fetch failed: ' . $response->body());
        }

        $result = $response->json();

        if (isset($result['data']['error_code']) && $result['data']['error_code'] !== 0) {
            throw new \RuntimeException('Douyin user info error: ' . ($result['data']['description'] ?? ''));
        }

        $data = $result['data'] ?? $result;

        return [
            'id' => $data['open_id'] ?? '',
            'name' => $data['nickname'] ?? '',
            'email' => null,
            'avatar' => $data['avatar'] ?? '',
            'openId' => $data['open_id'] ?? null,
            'raw' => $data,
        ];
    }
}
