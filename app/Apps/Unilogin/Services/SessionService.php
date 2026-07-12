<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\UserSession;
use Illuminate\Support\Str;

class SessionService
{
    public function create(int $userId, string $loginType, ?string $channel = null): string
    {
        $timeout = config('unilogin.session_timeout', 30);
        $sessionId = Str::random(64);

        UserSession::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'login_type' => $loginType,
            'login_channel' => $channel,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'device_info' => $this->parseDeviceInfo(request()->userAgent()),
            'expired_at' => now()->addMinutes($timeout),
            'status' => 1,
        ]);

        return $sessionId;
    }

    public function validate(string $sessionId): bool
    {
        $session = UserSession::where('session_id', $sessionId)
            ->where('status', 1)
            ->first();

        if (!$session) {
            return false;
        }

        return !$session->isExpired();
    }

    public function invalidate(string $sessionId): void
    {
        UserSession::where('session_id', $sessionId)
            ->where('status', 1)
            ->update(['status' => 0]);
    }

    public function invalidateAll(int $userId): int
    {
        return UserSession::where('user_id', $userId)
            ->where('status', 1)
            ->update(['status' => 0]);
    }

    public function cleanup(): int
    {
        return UserSession::where('status', 1)
            ->where('expired_at', '<', now())
            ->update(['status' => 0]);
    }

    protected function parseDeviceInfo(?string $userAgent): string
    {
        if (!$userAgent) {
            return '';
        }

        if (preg_match('/Mobile|Android|iPhone/i', $userAgent)) {
            return 'Mobile';
        }

        return 'Desktop';
    }
}
