<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class DingtalkAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://login.dingtalk.com/oauth2/auth';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://api.dingtalk.com/v1.0/oauth2/userAccessToken';
    }

    protected function getUserInfoEndpoint(): string
    {
        return '';
    }

    protected function getDefaultScope(): string
    {
        return 'openid';
    }

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
            'prompt' => 'consent',
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params);
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post($this->getTokenEndpoint(), [
            'clientId' => $clientId,
            'clientSecret' => $clientSecret,
            'code' => $code,
            'grantType' => 'authorization_code',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('DingTalk token exchange failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $openId = $tokenResult['openId'] ?? '';
        $unionId = $tokenResult['unionId'] ?? '';

        return [
            'id' => $openId,
            'name' => '',
            'email' => null,
            'avatar' => '',
            'openId' => $openId,
            'unionId' => $unionId,
            'raw' => $tokenResult ?? [],
        ];
    }
}
