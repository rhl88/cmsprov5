<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Account;
use Illuminate\Support\Facades\Log;

class StreakService
{
    protected FreebuffApiClient $client;

    public function __construct(FreebuffApiClient $client)
    {
        $this->client = $client;
    }

    public const BONUS_STREAK_DAYS = 7;

    public function refreshStreak(Account $account): ?array
    {
        try {
            $streak = $this->client->getStreak($account->token);
            if ($streak === null) {
                return null;
            }

            $account->update([
                'streak'            => $streak['streak'],
                'streak_checked_at' => now()->format('Y-m-d H:i:s'),
            ]);

            return $streak;
        } catch (\Throwable $e) {
            Log::warning('[Freebuffproxy] 刷新 streak 失败', [
                'account_id' => $account->id,
                'name'       => $account->name,
                'error'      => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function getBonusSessions(Account $account): int
    {
        $streak = (int) $account->streak;
        return $streak >= self::BONUS_STREAK_DAYS ? 1 : 0;
    }

    public function getStreakInfo(Account $account): array
    {
        $streak = (int) $account->streak;
        $unlocked = $streak >= self::BONUS_STREAK_DAYS;
        $remaining = max(0, self::BONUS_STREAK_DAYS - $streak);

        $filled = min($streak, self::BONUS_STREAK_DAYS);
        $line = str_repeat('●', $filled) . str_repeat('○', self::BONUS_STREAK_DAYS - $filled);

        if ($unlocked) {
            $note = '🎁 Streak perk: +1 bonus session every day';
        } else {
            $note = "🎁 {$remaining} more " . ($remaining === 1 ? 'day' : 'days') . ' to unlock +1 bonus session every day';
        }

        return [
            'streak'         => $streak,
            'bonus'          => $this->getBonusSessions($account),
            'unlocked'       => $unlocked,
            'remaining_days' => $remaining,
            'line'           => $line,
            'note'           => $note,
        ];
    }
}
