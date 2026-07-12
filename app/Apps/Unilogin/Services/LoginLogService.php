<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\LoginLog;

class LoginLogService
{
    public function logSuccess(?int $userId, string $loginType, ?string $channel = null): void
    {
        LoginLog::create([
            'user_id' => $userId,
            'login_type' => $loginType,
            'channel_code' => $channel,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'login_result' => 1,
            'risk_level' => 0,
        ]);
    }

    public function logFailure(?string $username, string $loginType, string $reason, ?string $channel = null, ?int $userId = null): void
    {
        LoginLog::create([
            'user_id' => $userId,
            'username' => $username,
            'login_type' => $loginType,
            'channel_code' => $channel,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'login_result' => 0,
            'fail_reason' => $reason,
            'risk_level' => 0,
        ]);
    }
}
