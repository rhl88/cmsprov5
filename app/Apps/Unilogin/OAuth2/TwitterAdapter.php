<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class TwitterAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://twitter.com/i/oauth2/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://api.twitter.com/2/oauth2/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://api.twitter.com/2/users/me';
    }

    protected function getDefaultScope(): string
    {
        return 'tweet.read users.read';
    }

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
            'code_challenge' => 'challenge',
            'code_challenge_method' => 'S256',
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params);
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $authHeader = 'Basic ' . base64_encode($clientId . ':' . $clientSecret);

        $response = Http::withHeaders([
            'Authorization' => $authHeader,
        ])->asForm()->post($this->getTokenEndpoint(), [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => 'challenge',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Twitter token exchange failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
        ])->get($this->getUserInfoEndpoint());

        if (!$response->successful()) {
            throw new \RuntimeException('Twitter user info fetch failed: ' . $response->body());
        }

        $responseData = $response->json();
        $data = $responseData['data'] ?? [];

        if (!isset($data['id'])) {
            throw new \RuntimeException('Twitter user info does not contain user data');
        }

        return [
            'id' => (string) $data['id'],
            'name' => $data['name'] ?? $data['username'] ?? '',
            'email' => null,
            'avatar' => $data['profile_image_url'] ?? '',
            'raw' => $responseData,
        ];
    }
}
