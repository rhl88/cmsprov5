<?php

namespace App\Apps\Unilogin\OAuth2;

class MicrosoftAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://login.microsoftonline.com/common/oauth2/v2.0/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://login.microsoftonline.com/common/oauth2/v2.0/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://graph.microsoft.com/v1.0/me';
    }

    protected function getDefaultScope(): string
    {
        return 'openid profile email User.Read';
    }

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
            'response_mode' => 'query',
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params);
    }

    protected function mapUserInfo(array $data): array
    {
        return [
            'id' => (string) ($data['id'] ?? ''),
            'name' => $data['displayName'] ?? '',
            'email' => $data['mail'] ?? $data['userPrincipalName'] ?? null,
            'avatar' => '',
            'raw' => $data,
        ];
    }
}
