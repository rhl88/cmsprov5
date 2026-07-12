<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class WeiboAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://api.weibo.com/oauth2/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://api.weibo.com/oauth2/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://api.weibo.com/2/users/show.json';
    }

    protected function getDefaultScope(): string
    {
        return 'email';
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $uid = $tokenResult['uid'] ?? null;
        if (!$uid) {
            throw new \RuntimeException('Weibo uid not found in token result. Cannot fetch user info.');
        }

        $response = Http::get($this->getUserInfoEndpoint(), [
            'access_token' => $accessToken,
            'uid' => $uid,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Weibo user info fetch failed: ' . $response->body());
        }

        $data = $response->json();

        return [
            'id' => (string) ($data['id'] ?? ''),
            'name' => $data['screen_name'] ?? '',
            'email' => $data['email'] ?? null,
            'avatar' => $data['avatar_large'] ?? $data['profile_image_url'] ?? '',
            'raw' => $data,
        ];
    }
}
