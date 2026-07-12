<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayProjectChannel;
use App\Apps\Payment\Models\PayRoutingRule;
use Illuminate\Support\Facades\Log;

class RoutingService
{
    public function matchRule(int $projectId, string $payMethod, float $amount): ?PayRoutingRule
    {
        Log::info('RoutingService: matchRule 开始', [
            'project_id' => $projectId,
            'pay_method' => $payMethod,
            'amount' => $amount,
        ]);

        $rules = PayRoutingRule::where('status', 1)
            ->where(function ($query) use ($projectId) {
                $query->where('project_id', 0)
                    ->orWhere('project_id', $projectId);
            })
            ->where(function ($query) use ($payMethod) {
                $query->whereNull('pay_method')
                    ->orWhere('pay_method', $payMethod);
            })
            ->where(function ($query) use ($amount) {
                $query->whereNull('amount_min')
                    ->orWhere('amount_min', '<=', $amount);
            })
            ->where(function ($query) use ($amount) {
                $query->whereNull('amount_max')
                    ->orWhere('amount_max', '>=', $amount);
            })
            ->where(function ($query) {
                $query->whereNull('time_start')
                    ->orWhereTime('time_start', '<=', now()->format('H:i:s'));
            })
            ->where(function ($query) {
                $query->whereNull('time_end')
                    ->orWhereTime('time_end', '>=', now()->format('H:i:s'));
            })
            ->orderByDesc('priority')
            ->orderByDesc('weight')
            ->get();

        Log::info('RoutingService: DB查询结果', [
            'total_rules' => $rules->count(),
            'rule_ids' => $rules->pluck('id')->toArray(),
        ]);

        foreach ($rules as $rule) {
            Log::info('RoutingService: 检查规则', [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'channel_id' => $rule->channel_id,
            ]);

            if (!$this->isChannelAvailable($projectId, $rule->channel_id)) {
                Log::info('RoutingService: 渠道不可用, 跳过', [
                    'rule_id' => $rule->id,
                    'channel_id' => $rule->channel_id,
                ]);
                continue;
            }

            if (!$this->checkDailyLimit($projectId, $rule->channel_id)) {
                Log::info('RoutingService: 日限额超限, 跳过', [
                    'rule_id' => $rule->id,
                    'channel_id' => $rule->channel_id,
                ]);
                continue;
            }

            if (!$this->checkSingleLimit($projectId, $rule->channel_id, $amount)) {
                Log::info('RoutingService: 单笔限额不匹配, 跳过', [
                    'rule_id' => $rule->id,
                    'channel_id' => $rule->channel_id,
                    'amount' => $amount,
                ]);
                continue;
            }

            Log::info('RoutingService: 匹配成功', [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'channel_id' => $rule->channel_id,
            ]);

            return $rule;
        }

        Log::warning('RoutingService: 无匹配规则', [
            'project_id' => $projectId,
            'pay_method' => $payMethod,
            'amount' => $amount,
            'db_rule_count' => $rules->count(),
        ]);

        return null;
    }

    public function listRules(array $params): array
    {
        $query = PayRoutingRule::query();

        if (!empty($params['project_id'])) {
            $query->where('project_id', $params['project_id']);
        }

        if (!empty($params['channel_id'])) {
            $query->where('channel_id', $params['channel_id']);
        }

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        $page = $params['page'] ?? 1;
        $pageSize = $params['page_size'] ?? 15;

        $paginator = $query->orderBy('priority', 'desc')
            ->orderBy('weight', 'desc')
            ->paginate($pageSize, ['*'], 'page', $page);

        return [
            'list' => $paginator->items(),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
        ];
    }

    public function createRule(array $data): PayRoutingRule
    {
        $channelId = $data['channel_id'] ?? null;
        if (empty($channelId) && !empty($data['pay_method'])) {
            $channel = \App\Apps\Payment\Models\PayChannel::where('code', $data['pay_method'])->first();
            $channelId = $channel ? $channel->id : null;
        }

        $rule = $this->doCreateSingleRule(array_merge($data, ['channel_id' => $channelId]));

        $this->ensureProjectChannel($rule->project_id, $rule->channel_id);

        return $rule;
    }

    public function createRulesForAllChannels(array $data): array
    {
        $rules = [];
        $channels = \App\Apps\Payment\Models\PayChannel::where('status', 1)->orderBy('sort')->get();

        foreach ($channels as $channel) {
            $ruleData = array_merge($data, [
                'channel_id' => $channel->id,
                'name' => ($data['name'] ?? '') . '(' . $channel->name . ')',
            ]);
            $rule = $this->doCreateSingleRule($ruleData);
            $this->ensureProjectChannel($rule->project_id, $channel->id);
            $rules[] = $rule;
        }

        return $rules;
    }

    private function doCreateSingleRule(array $data): PayRoutingRule
    {
        return PayRoutingRule::create([
            'project_id' => $data['project_id'] ?? 0,
            'channel_id' => $data['channel_id'],
            'name' => $data['name'],
            'priority' => $data['priority'] ?? 0,
            'weight' => $data['weight'] ?? 1,
            'pay_method' => !empty($data['pay_method']) ? $data['pay_method'] : null,
            'amount_min' => !empty($data['amount_min']) ? $data['amount_min'] : null,
            'amount_max' => !empty($data['amount_max']) ? $data['amount_max'] : null,
            'time_start' => !empty($data['time_start']) ? $data['time_start'] : null,
            'time_end' => !empty($data['time_end']) ? $data['time_end'] : null,
            'status' => $data['status'] ?? 1,
        ]);
    }

    public function updateRule(int $id, array $data): PayRoutingRule
    {
        $rule = PayRoutingRule::findOrFail($id);

        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'priority' => $data['priority'] ?? null,
            'weight' => $data['weight'] ?? null,
            'pay_method' => $data['pay_method'] ?? null,
            'amount_min' => $data['amount_min'] ?? null,
            'amount_max' => $data['amount_max'] ?? null,
            'time_start' => $data['time_start'] ?? null,
            'time_end' => $data['time_end'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn($value) => $value !== null);

        $rule->update($updateData);

        return $rule->fresh();
    }

    public function deleteRule(int $id): bool
    {
        $rule = PayRoutingRule::findOrFail($id);

        return $rule->delete();
    }

    private function isChannelAvailable(int $projectId, int $channelId): bool
    {
        $projectChannel = PayProjectChannel::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->where('status', 1)
            ->first();

        if (!$projectChannel && $projectId > 0) {
            $projectChannel = PayProjectChannel::where('project_id', 0)
                ->where('channel_id', $channelId)
                ->where('status', 1)
                ->first();
        }

        if (!$projectChannel && $projectId > 0) {
            $channelExists = \App\Apps\Payment\Models\PayChannel::where('id', $channelId)->exists();

            if ($channelExists) {
                $projectChannel = PayProjectChannel::firstOrCreate(
                    ['project_id' => $projectId, 'channel_id' => $channelId],
                    ['status' => 1]
                );
            }
        }

        return $projectChannel !== null;
    }

    private function ensureProjectChannel(int $projectId, int $channelId): void
    {
        if ($projectId <= 0 || $channelId <= 0) {
            return;
        }

        PayProjectChannel::firstOrCreate(
            ['project_id' => $projectId, 'channel_id' => $channelId],
            ['status' => 1]
        );
    }

    private function checkDailyLimit(int $projectId, int $channelId): bool
    {
        $projectChannel = PayProjectChannel::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->first();

        if (!$projectChannel || $projectChannel->daily_limit <= 0) {
            return true;
        }

        $todayPaid = PayOrder::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->whereIn('status', [1, 3, 4])
            ->whereDate('create_time', today())
            ->sum('amount');

        return $todayPaid < $projectChannel->daily_limit;
    }

    private function checkSingleLimit(int $projectId, int $channelId, float $amount): bool
    {
        $projectChannel = PayProjectChannel::where('project_id', $projectId)
            ->where('channel_id', $channelId)
            ->first();

        if (!$projectChannel) {
            return true;
        }

        if ($projectChannel->single_min > 0 && $amount < $projectChannel->single_min) {
            return false;
        }

        if ($projectChannel->single_max > 0 && $amount > $projectChannel->single_max) {
            return false;
        }

        return true;
    }
}
