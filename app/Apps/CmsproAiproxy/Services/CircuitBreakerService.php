<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\Channel;

class CircuitBreakerService
{
    const STATE_OPEN = 0;       // 熔断开启(渠道禁用)
    const STATE_HALF_OPEN = 1;  // 半开(允许有限请求测试)
    const STATE_CLOSED = 2;     // 正常

    const FAILURE_THRESHOLD = 3;     // 连续失败阈值
    const COOLDOWN_MINUTES = 5;       // 冷却时间(分钟)

    /**
     * 记录调用结果
     */
    public function recordAttempt(Channel $channel, bool $success): void
    {
        if ($success) {
            $this->recordSuccess($channel);
        } else {
            $this->recordFailure($channel);
        }
    }

    /**
     * 记录成功
     */
    protected function recordSuccess(Channel $channel): void
    {
        $channel->consecutive_failures = 0;
        $channel->last_success_time = now();

        // 如果渠道处于禁用状态，自动恢复
        if ($channel->status == 0) {
            $channel->status = 1;
            $channel->circuit_state = self::STATE_CLOSED;
        }

        $channel->save();
    }

    /**
     * 记录失败
     */
    protected function recordFailure(Channel $channel): void
    {
        $channel->consecutive_failures = ($channel->consecutive_failures ?? 0) + 1;
        $channel->last_failure_time = now();

        // 如果开启了自动禁用且达到阈值
        if ($channel->auto_ban && $channel->consecutive_failures >= self::FAILURE_THRESHOLD) {
            $channel->status = 0;
            $channel->circuit_state = self::STATE_OPEN;
        }

        $channel->save();
    }

    /**
     * 检查渠道是否可用
     */
    public function isAvailable(Channel $channel): bool
    {
        if ($channel->status == 1) {
            return true;
        }

        // 如果渠道被禁用但超过冷却期，设为半开状态允许测试
        if ($channel->last_failure_time) {
            $cooldownEnd = $channel->last_failure_time->copy()->addMinutes(self::COOLDOWN_MINUTES);
            if (now()->greaterThanOrEqualTo($cooldownEnd)) {
                $channel->circuit_state = self::STATE_HALF_OPEN;
                $channel->save();
                return true; // 半开状态下允许请求
            }
        }

        return false;
    }

    /**
     * 自动恢复禁用的渠道（定时任务调用）
     * @return int 恢复的渠道数量
     */
    public function recoverChannels(): int
    {
        $recovered = 0;

        $disabledChannels = Channel::where('status', 0)
            ->where('auto_ban', 1)
            ->where('last_failure_time', '<=', now()->subMinutes(self::COOLDOWN_MINUTES))
            ->get();

        foreach ($disabledChannels as $channel) {
            $channel->circuit_state = self::STATE_HALF_OPEN;
            $channel->save();

            // 尝试连通性测试
            try {
                $result = (new ChannelService())->testConnection($channel->id);
                $data = $result['data'] ?? [];

                if (!(isset($data['success']) && $data['success'] === false)) {
                    // 测试成功，恢复渠道
                    $channel->status = 1;
                    $channel->circuit_state = self::STATE_CLOSED;
                    $channel->consecutive_failures = 0;
                    $channel->save();

                    app(AbilityService::class)->updateAbilityStatus($channel->id, true);
                    $recovered++;
                } else {
                    // 测试失败，重置冷却时间
                    $channel->last_failure_time = now();
                    $channel->save();
                }
            } catch (\Throwable $e) {
                // 测试失败，保持禁用
                $channel->last_failure_time = now();
                $channel->save();
            }
        }

        return $recovered;
    }

    /**
     * 手动禁用渠道
     */
    public function disableChannel(Channel $channel, string $reason): void
    {
        $channel->status = 0;
        $channel->circuit_state = self::STATE_OPEN;
        $channel->last_failure_time = now();
        $channel->save();

        app(AbilityService::class)->updateAbilityStatus($channel->id, false);
    }

    /**
     * 手动恢复渠道
     */
    public function enableChannel(Channel $channel): void
    {
        $channel->status = 1;
        $channel->circuit_state = self::STATE_CLOSED;
        $channel->consecutive_failures = 0;
        $channel->save();

        app(AbilityService::class)->updateAbilityStatus($channel->id, true);
    }
}
