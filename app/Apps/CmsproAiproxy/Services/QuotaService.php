<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\Quota;
use App\Http\Responses\ApiResponse;

class QuotaService
{
    public function getList(array $params): array
    {
        $query = Quota::with('channel');

        if (isset($params['channel_id']) && $params['channel_id'] !== '') {
            $query->where('channel_id', $params['channel_id']);
        }
        if (isset($params['quota_type']) && $params['quota_type'] !== '') {
            $query->where('quota_type', $params['quota_type']);
        }
        if (isset($params['model']) && $params['model'] !== '') {
            $query->where('model', $params['model']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(fn ($item) => $this->formatItem($item));

        return ApiResponse::paginate($items);
    }

    public function find(int $id): array
    {
        $item = Quota::with('channel')->find($id);
        if (!$item) {
            return ApiResponse::error(50002, '额度记录不存在');
        }
        return ApiResponse::success($this->formatItem($item));
    }

    public function create(array $data): array
    {
        $data['quota_remaining'] = $data['quota_limit'] - ($data['quota_used'] ?? 0);
        $item = Quota::create($data);
        $item->load('channel');
        return ApiResponse::success($this->formatItem($item));
    }

    public function update(int $id, array $data): array
    {
        $item = Quota::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '额度记录不存在');
        }

        if (isset($data['quota_limit'])) {
            $data['quota_remaining'] = $data['quota_limit'] - $item->quota_used;
        }

        $item->update($data);
        $item->load('channel');
        return ApiResponse::success($this->formatItem($item));
    }

    public function delete(int $id): array
    {
        $item = Quota::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '额度记录不存在');
        }

        $item->delete();
        return ApiResponse::success();
    }

    /**
     * 检查渠道+模型+类型的配额是否可用
     * @return array ['allowed' => bool, 'quota' => Quota|null, 'reason' => string]
     */
    public function checkQuota(int $channelId, ?string $model, string $quotaType): array
    {
        $query = Quota::where('channel_id', $channelId)
            ->where('quota_type', $quotaType);

        // 优先匹配具体模型，找不到则回退到渠道级（model=''）
        $quota = null;
        if ($model) {
            $quota = $query->where('model', $model)->first();
        }
        if (!$quota) {
            $quota = $query->where('model', '')->orWhereNull('model')->first();
        }
        if (!$quota) {
            return ['allowed' => true, 'quota' => null, 'reason' => ''];
        }

        // 检查是否需要重置
        $this->maybeResetQuota($quota);

        // 重新加载获取最新数据
        $quota->refresh();

        if ($quota->quota_used >= $quota->quota_limit) {
            $label = $model ?: $quota->channel?->name;
            return ['allowed' => false, 'quota' => $quota, 'reason' => "{$label} {$quotaType} 额度已用完 ({$quota->quota_used}/{$quota->quota_limit})"];
        }

        return ['allowed' => true, 'quota' => $quota, 'reason' => ''];
    }

    /**
     * 消费配额
     */
    public function consumeQuota(int $channelId, ?string $model, string $quotaType, int $amount = 1): void
    {
        $quota = null;
        $query = Quota::where('channel_id', $channelId)
            ->where('quota_type', $quotaType);

        if ($model) {
            $quota = $query->where('model', $model)->first();
        }
        if (!$quota) {
            $quota = $query->where('model', '')->orWhereNull('model')->first();
        }
        if (!$quota) {
            return;
        }

        // 先检查是否需要重置
        $this->maybeResetQuota($quota);
        $quota->refresh();

        $quota->quota_used += $amount;
        $quota->quota_remaining = max(0, $quota->quota_limit - $quota->quota_used);
        $quota->save();
    }

    /**
     * 根据 reset_type 判断是否需要重置额度
     */
    protected function maybeResetQuota(Quota $quota): void
    {
        $now = now();
        $resetAt = $quota->reset_at ? \Carbon\Carbon::parse($quota->reset_at) : null;

        $shouldReset = false;

        switch ($quota->reset_type) {
            case 'rolling_window':
                // 滚动窗口：reset_at 记录的是窗口起始时间，窗口过期则重置
                if ($resetAt && $now->greaterThanOrEqualTo($resetAt->copy()->addMinutes($quota->window_minutes ?? 60))) {
                    $shouldReset = true;
                } elseif (!$resetAt) {
                    $shouldReset = true;
                }
                break;

            case 'daily':
                // 自然日重置：检查是否已过重置小时点
                if ($resetAt) {
                    $nextReset = $resetAt->copy()->addDay()->setHour($quota->reset_hour ?? 0)->setMinute(0)->setSecond(0);
                    if ($now->greaterThanOrEqualTo($nextReset)) {
                        $shouldReset = true;
                    }
                } else {
                    $shouldReset = true;
                }
                break;

            case 'monthly':
                // 自然月重置：检查是否已过月重置日
                if ($resetAt && $quota->reset_day && $quota->reset_hour !== null) {
                    $nextReset = $resetAt->copy()->addMonthsNoOverflow(1)->setDay($quota->reset_day)->setHour($quota->reset_hour)->setMinute(0)->setSecond(0);
                    if ($now->greaterThanOrEqualTo($nextReset)) {
                        $shouldReset = true;
                    }
                } elseif (!$resetAt) {
                    $shouldReset = true;
                }
                break;

            case 'periodic':
                // 周期滚动：检查距离上次重置是否超过周期天数
                if ($resetAt && $quota->period_days) {
                    $nextReset = $resetAt->copy()->addDays($quota->period_days);
                    if ($now->greaterThanOrEqualTo($nextReset)) {
                        $shouldReset = true;
                    }
                } elseif (!$resetAt) {
                    $shouldReset = true;
                }
                break;
        }

        if ($shouldReset) {
            $quota->quota_used = 0;
            $quota->quota_remaining = $quota->quota_limit;
            $quota->reset_at = $now;
            $quota->save();
        }
    }

    protected function formatItem(Quota $item): array
    {
        $resetLabels = [
            'rolling_window' => '滚动窗口',
            'daily' => '自然日重置',
            'monthly' => '自然月重置',
            'periodic' => '周期滚动',
        ];
        $resetDesc = $resetLabels[$item->reset_type] ?? $item->reset_type;
        if ($item->reset_type === 'rolling_window' && $item->window_minutes) {
            $desc = '每' . ($item->window_minutes >= 1440 ? ($item->window_minutes / 1440) . '天' : ($item->window_minutes >= 60 ? ($item->window_minutes / 60) . '小时' : $item->window_minutes . '分钟')) . '滚动';
        } elseif ($item->reset_type === 'daily' && $item->reset_hour !== null) {
            $desc = '每日 ' . sprintf('%02d:00 UTC', $item->reset_hour);
        } elseif ($item->reset_type === 'monthly' && $item->reset_day && $item->reset_hour !== null) {
            $desc = '每月 ' . $item->reset_day . '号 ' . sprintf('%02d:00 UTC', $item->reset_hour);
        } elseif ($item->reset_type === 'periodic' && $item->period_days) {
            $desc = '每 ' . $item->period_days . ' 天周期';
        } else {
            $desc = $resetDesc;
        }

        return [
            'id' => $item->id,
            'channel_id' => $item->channel_id,
            'channel_name' => $item->channel?->name,
            'model' => $item->model,
            'model_label' => $item->model ?: '渠道级（全部模型）',
            'quota_type' => $item->quota_type,
            'quota_limit' => $item->quota_limit,
            'quota_used' => $item->quota_used,
            'quota_remaining' => $item->quota_remaining,
            'usage_percent' => $item->quota_limit > 0 ? round($item->quota_used / $item->quota_limit * 100, 1) : 0,
            'reset_type' => $item->reset_type,
            'reset_type_label' => $desc,
            'window_minutes' => $item->window_minutes,
            'reset_hour' => $item->reset_hour,
            'reset_day' => $item->reset_day,
            'period_days' => $item->period_days,
            'reset_at' => $item->reset_at,
            'create_time' => $item->create_time,
            'update_time' => $item->update_time,
        ];
    }
}
