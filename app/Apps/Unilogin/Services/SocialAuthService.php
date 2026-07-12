<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\Channel;
use App\Apps\Unilogin\Models\OAuthState;
use App\Models\User;
use App\Models\UserThirdParty;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SocialAuthService
{
    public function __construct(
        protected ChannelManager $channelManager,
        protected SessionService $sessionService,
        protected LoginLogService $loginLogService,
    ) {}

    public function getAuthorizeUrl(string $channelCode, string $mode = 'login'): string
    {
        $channel = Channel::where('channel_code', $channelCode)
            ->where('status', 1)
            ->first();

        if (!$channel) {
            throw new \RuntimeException('渠道未启用或不存在');
        }

        $adapter = $this->channelManager->getAdapter($channelCode);
        if (!$adapter) {
            throw new \RuntimeException('适配器未注册');
        }

        $state = Str::random(64);
        $redirectUri = $channel->redirect_uri ?: url("/api/auth/social/{$channelCode}/callback");

        OAuthState::create([
            'state' => $state,
            'user_id' => auth()->id(),
            'channel_code' => $channelCode,
            'redirect_uri' => request('redirect_uri'),
            'mode' => $mode,
            'expires_at' => now()->addMinutes(10),
        ]);

        return $adapter->getAuthorizeUrl(
            $channel->client_id,
            $redirectUri,
            $state,
            $channel->scope
        );
    }

    public function handleCallback(string $channelCode, string $code, string $state): array
    {
        $oauthState = OAuthState::where('state', $state)
            ->where('used', 0)
            ->first();

        if (!$oauthState || $oauthState->isExpired()) {
            throw new \RuntimeException('无效或已过期的state参数');
        }

        $oauthState->markUsed();

        $channel = Channel::where('channel_code', $channelCode)->first();
        if (!$channel) {
            throw new \RuntimeException('渠道不存在');
        }

        $adapter = $this->channelManager->getAdapter($channelCode);
        if (!$adapter) {
            throw new \RuntimeException('适配器未注册');
        }

        $tokenResult = $adapter->getToken(
            $channel->client_id,
            $channel->client_secret,
            $code,
            $channel->redirect_uri ?: url("/api/auth/social/{$channelCode}/callback")
        );

        $socialUser = $adapter->getUserInfo($tokenResult['access_token'] ?? '', $tokenResult);
        $socialId = $socialUser['id'] ?? '';

        if ($oauthState->mode === 'bind') {
            $this->bindSocialAccount($oauthState->user_id, $channelCode, $socialId, $socialUser);
            return ['mode' => 'bind', 'channel_code' => $channelCode];
        }

        $binding = UserThirdParty::where('platform', $channelCode)
            ->where('open_id', $socialId)
            ->first();

        if ($binding) {
            $user = User::find($binding->user_id);
            if (!$user || $user->status != 1) {
                throw new \RuntimeException('账号已被禁用');
            }

            $sessionId = $this->sessionService->create($user->id, 'social', $channelCode);
            $this->loginLogService->logSuccess($user->id, 'social', $channelCode);

            return [
                'mode' => 'login',
                'user' => $user,
                'session_id' => $sessionId,
            ];
        }

        $user = $this->autoRegister($channelCode, $socialUser);
        $this->bindSocialAccount($user->id, $channelCode, $socialId, $socialUser);

        $sessionId = $this->sessionService->create($user->id, 'social', $channelCode);
        $this->loginLogService->logSuccess($user->id, 'social', $channelCode);

        return [
            'mode' => 'login',
            'user' => $user,
            'session_id' => $sessionId,
            'is_new' => true,
        ];
    }

    public function bindSocialAccount(int $userId, string $channelCode, string $socialId, array $socialUser): void
    {
        UserThirdParty::updateOrCreate(
            ['user_id' => $userId, 'platform' => $channelCode],
            [
                'open_id' => $socialId,
                'nickname' => $socialUser['name'] ?? '',
                'avatar' => $socialUser['avatar'] ?? '',
                'raw_data' => json_encode($socialUser['raw'] ?? $socialUser),
            ]
        );
    }

    public function unbindSocialAccount(int $userId, string $channelCode): void
    {
        UserThirdParty::where('user_id', $userId)
            ->where('platform', $channelCode)
            ->delete();
    }

    protected function autoRegister(string $channelCode, array $socialUser): User
    {
        return User::create([
            'username' => ($socialUser['name'] ?? 'user') . '_' . Str::random(6),
            'email' => $socialUser['email'] ?? null,
            'password' => Hash::make(Str::random(32)),
            'status' => 1,
        ]);
    }
}
