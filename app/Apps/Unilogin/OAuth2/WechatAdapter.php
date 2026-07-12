<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class WechatAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://open.weixin.qq.com/connect/oauth2/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://api.weixin.qq.com/sns/oauth2/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://api.weixin.qq.com/sns/userinfo';
    }

    protected function getDefaultScope(): string
    {
        return 'snsapi_userinfo';
    }

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        $params = [
            'appid' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params) . '#wechat_redirect';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::get($this->getTokenEndpoint(), [
            'appid' => $clientId,
            'secret' => $clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('WeChat token exchange failed: ' . $response->body());
        }

        $data = $response->json();

        if (isset($data['errcode']) && $data['errcode'] !== 0) {
            throw new \RuntimeException('WeChat token exchange error (' . $data['errcode'] . '): ' . ($data['errmsg'] ?? ''));
        }

        return $data;
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $openid = $tokenResult['openid'] ?? null;
        if (!$openid) {
            throw new \RuntimeException('WeChat openid not found in token result. Cannot fetch user info.');
        }

        $scope = $tokenResult['scope'] ?? '';
        if ($scope === 'snsapi_base') {
            return [
                'id' => $openid,
                'name' => '',
                'email' => null,
                'avatar' => '',
                'openId' => $openid,
                'unionId' => $tokenResult['unionid'] ?? null,
                'raw' => $tokenResult,
            ];
        }

        $response = Http::get($this->getUserInfoEndpoint(), [
            'access_token' => $accessToken,
            'openid' => $openid,
            'lang' => 'zh_CN',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('WeChat user info fetch failed: ' . $response->body());
        }

        $data = $response->json();

        if (isset($data['errcode']) && $data['errcode'] !== 0) {
            throw new \RuntimeException('WeChat user info error (' . $data['errcode'] . '): ' . ($data['errmsg'] ?? ''));
        }

        return [
            'id' => (string) ($data['openid'] ?? $openid),
            'name' => $data['nickname'] ?? '',
            'email' => null,
            'avatar' => $data['headimgurl'] ?? '',
            'openId' => (string) ($data['openid'] ?? $openid),
            'unionId' => $data['unionid'] ?? $tokenResult['unionid'] ?? null,
            'raw' => $data,
        ];
    }
}
