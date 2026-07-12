<?php

namespace App\Apps\Unilogin\OAuth2;

use Illuminate\Support\Facades\Http;

class GithubAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://github.com/login/oauth/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://github.com/login/oauth/access_token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return 'https://api.github.com/user';
    }

    protected function getDefaultScope(): string
    {
        return 'user:email';
    }

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array
    {
        $response = Http::withHeaders([
            'Accept' => 'application/json',
        ])->asForm()->post($this->getTokenEndpoint(), [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('GitHub token exchange failed: ' . $response->body());
        }

        return $response->json();
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
        ])->get($this->getUserInfoEndpoint());

        if (!$response->successful()) {
            throw new \RuntimeException('GitHub user info fetch failed: ' . $response->body());
        }

        $data = $response->json();

        $email = $data['email'] ?? null;
        if (!$email) {
            $email = $this->fetchPrimaryEmail($accessToken);
        }

        return [
            'id' => (string) ($data['id'] ?? ''),
            'name' => $data['name'] ?? $data['login'] ?? '',
            'email' => $email,
            'avatar' => $data['avatar_url'] ?? '',
            'raw' => $data,
        ];
    }

    private function fetchPrimaryEmail(string $accessToken): ?string
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Accept' => 'application/json',
            ])->get('https://api.github.com/user/emails');

            if (!$response->successful()) {
                return null;
            }

            $emails = $response->json();
            foreach ($emails as $emailEntry) {
                if (($emailEntry['primary'] ?? false) && ($emailEntry['verified'] ?? false)) {
                    return $emailEntry['email'] ?? null;
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
