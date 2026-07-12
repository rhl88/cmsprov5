<?php

namespace App\Apps\Unilogin\OAuth2;

class LinkedinAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://www.linkedin.com/oauth/v2/authorization';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://www.linkedin.com/oauth/v2/accessToken';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://api.linkedin.com/v2/userinfo';
    }

    protected function getDefaultScope(): string
    {
        return 'openid profile email';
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
