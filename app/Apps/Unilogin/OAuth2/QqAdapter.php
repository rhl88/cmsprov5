<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class QqAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://graph.qq.com/oauth2.0/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://graph.qq.com/oauth2.0/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://graph.qq.com/user/get_user_info';
    }

    protected function getDefaultScope(): string
    {
        return 'get_user_info';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::get($this->getTokenEndpoint(), [
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('QQ token exchange failed: ' . $response->body());
        }

        return $this->parseQqResponse($response->body());
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $openid = $tokenResult['openid'] ?? null;
        $unionid = $tokenResult['unionid'] ?? null;
        $clientId = $tokenResult['client_id'] ?? '';

        if (!$openid) {
            $openIdResult = $this->fetchOpenId($accessToken);
            $openid = $openIdResult['openid'] ?? null;
            $unionid = $openIdResult['unionid'] ?? $unionid;
            $clientId = $openIdResult['client_id'] ?? $clientId;
        }

        if (!$openid) {
            throw new \RuntimeException('QQ openid not found. Cannot fetch user info.');
        }

        $response = Http::get($this->getUserInfoEndpoint(), [
            'access_token' => $accessToken,
            'oauth_consumer_key' => $clientId,
            'openid' => $openid,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('QQ user info fetch failed: ' . $response->body());
        }

        $data = $response->json();

        if (isset($data['ret']) && $data['ret'] !== 0) {
            throw new \RuntimeException('QQ user info error: ' . ($data['msg'] ?? ''));
        }

        return [
            'id' => $openid,
            'name' => $data['nickname'] ?? '',
            'email' => null,
            'avatar' => $data['figureurl_qq_2'] ?? $data['figureurl_qq_1'] ?? '',
            'openId' => $openid,
            'unionId' => $unionid,
            'raw' => $data,
        ];
    }

    private function fetchOpenId(string $accessToken): array
    {
        $response = Http::get('https://graph.qq.com/oauth2.0/me', [
            'access_token' => $accessToken,
            'unionid' => 1,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('QQ openid fetch failed: ' . $response->body());
        }

        return $this->parseQqResponse($response->body());
    }

    private function parseQqResponse(string $body): array
    {
        $body = trim($body);

        $json = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }

        if (preg_match('/callback\s*\(\s*(\{[\s\S]*\})\s*\)/', $body, $matches)) {
            $json = json_decode($matches[1], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
                return $json;
            }
        }

        $result = [];
        parse_str($body, $result);
        return $result;
    }
}
