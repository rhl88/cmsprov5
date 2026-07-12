<?php

namespace App\Apps\Unilogin\OAuth2;

class GoogleAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://oauth2.googleapis.com/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://openidconnect.googleapis.com/v1/userinfo';
    }

    protected function getDefaultScope(): string
    {
        return 'openid profile email';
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
            'access_type' => 'offline',
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params);
    }

    protected function mapUserInfo(array $data): array
    {
        return [
            'id' => (string) ($data['sub'] ?? ''),
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['picture'] ?? '',
            'raw' => $data,
        ];
    }
}
