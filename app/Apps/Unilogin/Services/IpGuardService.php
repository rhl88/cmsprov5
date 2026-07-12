<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\IpBlacklist;
use App\Apps\Unilogin\Models\IpWhitelist;

class IpGuardService
{
    public function isBlocked(string $ip): bool
    {
        if ($this->isWhitelisted($ip)) {
            return false;
        }

        $records = IpBlacklist::where('status', 1)->get();
        foreach ($records as $record) {
            if ($record->matchesIp($ip)) {
                if ($record->expires_at && $record->expires_at->isPast()) {
                    $record->update(['status' => 0]);
                    continue;
                }
                return true;
            }
        }

        return false;
    }

    public function isWhitelisted(string $ip): bool
    {
        $records = IpWhitelist::where('status', 1)->get();
        foreach ($records as $record) {
            if ($record->matchesIp($ip)) {
                return true;
            }
        }

        return false;
    }

    public function blockIp(string $ip, ?string $reason = null, ?string $addedBy = null): IpBlacklist
    {
        return IpBlacklist::updateOrCreate(
            ['ip_address' => $ip],
            [
                'reason' => $reason,
                'added_by' => $addedBy ?? auth()->user()->username ?? 'system',
                'auto_blocked' => 0,
                'status' => 1,
            ]
        );
    }

    public function unblockIp(int $id): void
    {
        IpBlacklist::where('id', $id)->update(['status' => 0]);
    }

    public function addWhitelist(string $ip, ?string $reason = null): IpWhitelist
    {
        return IpWhitelist::updateOrCreate(
            ['ip_address' => $ip],
            [
                'reason' => $reason,
                'added_by' => auth()->user()->username ?? 'system',
                'status' => 1,
            ]
        );
    }

    public function removeWhitelist(int $id): void
    {
        IpWhitelist::where('id', $id)->update(['status' => 0]);
    }

    public function autoBlockIfNeeded(string $ip, int $failCount): void
    {
        $maxAttempts = config('unilogin.max_login_attempts', 5);
        if ($failCount >= $maxAttempts) {
            $lockDuration = config('unilogin.lock_duration', 30);
            IpBlacklist::updateOrCreate(
                ['ip_address' => $ip],
                [
                    'reason' => "连续登录失败{$failCount}次，自动封禁",
                    'auto_blocked' => 1,
                    'expires_at' => now()->addMinutes($lockDuration),
                    'status' => 1,
                ]
            );
        }
    }
}
