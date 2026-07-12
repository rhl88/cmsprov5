<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

abstract class BaseAdapter implements OAuth2AdapterInterface
{
    abstract protected function getAuthorizeEndpoint(): string;

    abstract protected function getTokenEndpoint(): string;

    abstract protected function getUserInfoEndpoint(): string;

    abstract protected function getDefaultScope(): string;

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        return $this->getAuthorizeEndpoint() . '?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
        ]);
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::asForm()->post($this->getTokenEndpoint(), [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Token exchange failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
        ])->get($this->getUserInfoEndpoint());

        if (!$response->successful()) {
            throw new \RuntimeException('User info fetch failed: ' . $response->body());
        }

        return $this->mapUserInfo($response->json());
    }

    protected function mapUserInfo(array $data): array
    {
        return [
            'id' => (string) ($data['id'] ?? $data['sub'] ?? $data['openid'] ?? $data['uid'] ?? ''),
            'name' => $data['name'] ?? $data['nickname'] ?? $data['login'] ?? $data['username'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['avatar_url'] ?? $data['picture'] ?? $data['avatar'] ?? $data['headimgurl'] ?? '',
            'raw' => $data,
        ];
    }
}
