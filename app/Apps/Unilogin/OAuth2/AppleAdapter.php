<?php

namespace App\Apps\Unilogin\OAuth2;

class AppleAdapter extends BaseAdapter
{
    protected function getAuthorizeEndpoint(): string
    {
        return 'https://appleid.apple.com/auth/authorize';
    }

    protected function getTokenEndpoint(): string
    {
        return 'https://appleid.apple.com/auth/token';
    }

    protected function getUserInfoEndpoint(): string
    {
        return '';
    }

    protected function getDefaultScope(): string
    {
        return 'name email';
    }

    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string
    {
        $params = [
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope ?? $this->getDefaultScope(),
            'state' => $state,
            'response_mode' => 'form_post',
        ];

        return $this->getAuthorizeEndpoint() . '?' . http_build_query($params);
    }

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array
    {
        $idToken = $tokenResult['id_token'] ?? null;
        if (!$idToken) {
            throw new \RuntimeException('Apple id_token not found in token result. Cannot extract user info.');
        }

        $payload = $this->decodeJwtPayload($idToken);
        if (!$payload || !isset($payload['sub'])) {
            throw new \RuntimeException('Apple id_token does not contain a valid sub claim.');
        }

        return [
            'id' => (string) $payload['sub'],
            'name' => $tokenResult['user_name'] ?? '',
            'email' => $payload['email'] ?? null,
            'avatar' => '',
            'raw' => $payload,
        ];
    }

    private function decodeJwtPayload(string $token): ?array
    {
        try {
            $parts = explode('.', $token);
            if (count($parts) !== 3) {
                return null;
            }

            $payload = $parts[1];
            $remainder = strlen($payload) % 4;
            if ($remainder > 0) {
                $payload .= str_repeat('=', 4 - $remainder);
            }

            $decoded = base64_decode(strtr($payload, '-_', '+/'));

            return json_decode($decoded, true);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
