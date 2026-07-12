<?php

namespace App\Apps\Unilogin\OAuth2;

interface OAuth2AdapterInterface
{
    public function getAuthorizeUrl(string $clientId, string $redirectUri, string $state, ?string $scope = null): string;

    public function getToken(string $clientId, string $clientSecret, string $code, string $redirectUri): array;

    public function getUserInfo(string $accessToken, ?array $tokenResult = null): array;
}
