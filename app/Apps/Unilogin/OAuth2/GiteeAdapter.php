<?php

namespace App\Apps\Unilogin\OAuth2;

class GiteeAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://gitee.com/oauth/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://gitee.com/oauth/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://gitee.com/api/v5/user';
    }

    protected function getDefaultScope(): string
    {
        return 'user_info emails';
    }

    protected function mapUserInfo(array $data): array
    {
        return [
            'id' => (string) ($data['id'] ?? ''),
            'name' => $data['name'] ?? $data['login'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['avatar_url'] ?? '',
            'raw' => $data,
        ];
    }
}
