<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class FacebookAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://www.facebook.com/v18.0/dialog/oauth';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://graph.facebook.com/v18.0/oauth/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://graph.facebook.com/me';
    }

    protected function getDefaultScope(): string
    {
        return 'email public_profile';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::get($this->getTokenEndpoint(), [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Facebook token exchange failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $response = Http::get($this->getUserInfoEndpoint(), [
            'access_token' => $accessToken,
            'fields' => 'id,name,email,picture',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Facebook user info fetch failed: ' . $response->body());
        }

        $data = $response->json();

        return [
            'id' => (string) ($data['id'] ?? ''),
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['picture']['data']['url'] ?? '',
            'raw' => $data,
        ];
    }
}
