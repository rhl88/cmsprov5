<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\LoginLog;
use App\Apps\Unilogin\Models\RiskRule;
use Illuminate\Support\Collection;

class RiskAssessmentService
{
    public function assessLogin(?int $userId, string $ip, string $loginType): int
    {
        $riskLevel = 0;

        if ($this->ipGuardService()->isBlocked($ip)) {
            return 2;
        }

        $recentFails = LoginLog::where('ip_address', $ip)
            ->where('login_result', 0)
            ->where('create_time', '>=', now()->subMinutes(30))
            ->count();

        if ($recentFails >= 5) {
            $riskLevel = max($riskLevel, 2);
        } elseif ($recentFails >= 3) {
            $riskLevel = max($riskLevel, 1);
        }

        foreach ($this->getActiveRules() as $rule) {
            if ($this->evaluateRule($rule, $userId, $ip, $loginType)) {
                if ($rule->action === 'block') {
                    return 2;
                }
                $riskLevel = max($riskLevel, 1);
            }
        }

        return $riskLevel;
    }

    public function checkLoginRate(string $ip, ?string $username = null): bool
    {
        $count = LoginLog::where('ip_address', $ip)
            ->where('create_time', '>=', now()->subMinutes(5))
            ->count();

        return $count < 20;
    }

    public function getActiveRules(): Collection
    {
        return RiskRule::where('status', 1)
            ->orderBy('priority', 'desc')
            ->get();
    }

    protected function evaluateRule(RiskRule $rule, ?int $userId, string $ip, string $loginType): bool
    {
        $conditions = $rule->conditions;

        if ($rule->rule_type === 'login_rate') {
            $maxAttempts = $conditions['max_attempts'] ?? 5;
            $windowMinutes = $conditions['window_minutes'] ?? 30;

            $count = LoginLog::where('ip_address', $ip)
                ->where('login_result', 0)
                ->where('create_time', '>=', now()->subMinutes($windowMinutes))
                ->count();

            return $count >= $maxAttempts;
        }

        return false;
    }

    protected function ipGuardService(): IpGuardService
    {
        return app(IpGuardService::class);
    }
}
