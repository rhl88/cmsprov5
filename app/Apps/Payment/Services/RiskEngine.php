<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\RiskDeviceFingerprint;
use App\Apps\Payment\Models\RiskIpBlacklist;
use App\Apps\Payment\Models\RiskRule;
use App\Apps\Payment\Models\RiskRuleLog;

class RiskEngine
{
    private const ACTION_PRIORITY = [
        'captcha' => 1,
        'review' => 2,
        'reject' => 3,
    ];

    public function evaluateRisk(int $projectId, array $data): array
    {
        try {
            $rules = RiskRule::where('status', 1)
                ->where(function ($query) use ($projectId) {
                    $query->where('project_id', 0)
                        ->orWhere('project_id', $projectId);
                })
                ->orderByDesc('priority')
                ->get();

            $matchedRules = [];
            $maxAction = '';
            $maxPriority = 0;

            foreach ($rules as $rule) {
                $matched = $this->evaluateRule($rule, $projectId, $data);

                if ($matched) {
                    $matchedRules[] = [
                        'rule_id' => $rule->id,
                        'rule_name' => $rule->name,
                        'type' => $rule->type,
                        'action' => $rule->action,
                    ];

                    $actionPriority = self::ACTION_PRIORITY[$rule->action] ?? 0;

                    if ($actionPriority > $maxPriority) {
                        $maxPriority = $actionPriority;
                        $maxAction = $rule->action;
                    }

                    RiskRuleLog::create([
                        'rule_id' => $rule->id,
                        'order_id' => 0,
                        'action' => $rule->action,
                        'result' => $matched,
                        'client_ip' => $data['client_ip'] ?? null,
                    ]);
                }
            }

            $passed = empty($matchedRules) || $maxAction === 'captcha';

            return [
                'passed' => $passed,
                'action' => $maxAction,
                'matched_rules' => $matchedRules,
            ];
        } catch (\Throwable $e) {
            return [
                'passed' => true,
                'action' => '',
                'matched_rules' => [],
                'error' => $e->getMessage(),
            ];
        }
    }

    private function evaluateRule(RiskRule $rule, int $projectId, array $data): ?array
    {
        return match ($rule->type) {
            'amount_limit' => $this->evaluateAmountLimit($rule, $projectId, $data),
            'frequency' => $this->evaluateFrequency($rule, $projectId, $data),
            'ip_blacklist' => $this->evaluateIpBlacklist($rule, $data),
            'device' => $this->evaluateDevice($rule, $data),
            default => null,
        };
    }

    private function evaluateAmountLimit(RiskRule $rule, int $projectId, array $data): ?array
    {
        $config = $rule->config;
        $amount = (float) ($data['amount'] ?? 0);

        if (isset($config['single_max']) && $amount > (float) $config['single_max']) {
            return ['reason' => '单笔金额超限', 'amount' => $amount, 'max' => $config['single_max']];
        }

        if (isset($config['daily_max'])) {
            $todayAmount = PayOrder::where('project_id', $projectId)
                ->whereIn('status', [0, 1, 3, 4])
                ->whereDate('create_time', today())
                ->sum('amount');

            if ($todayAmount + $amount > (float) $config['daily_max']) {
                return ['reason' => '日累计金额超限', 'daily_amount' => $todayAmount + $amount, 'max' => $config['daily_max']];
            }
        }

        return null;
    }

    private function evaluateFrequency(RiskRule $rule, int $projectId, array $data): ?array
    {
        $config = $rule->config;
        $windowMinutes = (int) ($config['window_minutes'] ?? 60);
        $maxCount = (int) ($config['max_count'] ?? 10);

        $query = PayOrder::where('project_id', $projectId);

        if (!empty($data['client_ip'])) {
            $query->where('client_ip', $data['client_ip']);
        }

        $count = $query->where('create_time', '>=', now()->subMinutes($windowMinutes))
            ->count();

        if ($count >= $maxCount) {
            return ['reason' => '交易频率超限', 'count' => $count, 'max_count' => $maxCount, 'window' => $windowMinutes];
        }

        return null;
    }

    private function evaluateIpBlacklist(RiskRule $rule, array $data): ?array
    {
        $clientIp = $data['client_ip'] ?? null;

        if (empty($clientIp)) {
            return null;
        }

        $blacklist = RiskIpBlacklist::where('ip', $clientIp)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->first();

        if ($blacklist) {
            return ['reason' => 'IP在黑名单中', 'ip' => $clientIp, 'type' => $blacklist->type];
        }

        return null;
    }

    private function evaluateDevice(RiskRule $rule, array $data): ?array
    {
        $fingerprint = $data['device_fingerprint'] ?? null;

        if (empty($fingerprint)) {
            return null;
        }

        $config = $rule->config;
        $riskThreshold = (int) ($config['risk_threshold'] ?? 80);

        $device = RiskDeviceFingerprint::where('fingerprint', $fingerprint)->first();

        if ($device && $device->risk_score >= $riskThreshold) {
            return ['reason' => '设备风险分数过高', 'fingerprint' => $fingerprint, 'risk_score' => $device->risk_score, 'threshold' => $riskThreshold];
        }

        return null;
    }
}
