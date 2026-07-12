<?php

namespace App\Apps\Points\Services;

use App\Apps\Points\Models\PointsRule;
use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Models\SourceChannel;
use App\Apps\Points\Models\Transaction;
use App\Http\Responses\ApiResponse;

class TransactionService
{
    public function getList(array $params): array
    {
        $query = Transaction::with(['user', 'pointsType']);

        if (isset($params['user_id']) && $params['user_id'] !== '') {
            $query->where('user_id', $params['user_id']);
        }

        if (isset($params['points_type_id']) && $params['points_type_id'] !== '') {
            $query->where('points_type_id', $params['points_type_id']);
        }

        if (isset($params['change_type']) && $params['change_type'] !== '') {
            $query->where('change_type', $params['change_type']);
        }

        if (isset($params['source']) && $params['source'] !== '') {
            $query->where('source', $params['source']);
        }

        if (isset($params['start_time']) && $params['start_time'] !== '') {
            $query->where('create_time', '>=', $params['start_time']);
        }

        if (isset($params['end_time']) && $params['end_time'] !== '') {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatTransaction($item);
        });

        return ApiResponse::paginate($items);
    }

    public function getUserTransactions(int $userId, array $params): array
    {
        $params['user_id'] = $userId;
        return $this->getList($params);
    }

    protected function formatTransaction(Transaction $transaction): array
    {
        $user = $transaction->user;
        $pointsType = $transaction->pointsType;

        return [
            'id' => $transaction->id,
            'user_id' => $transaction->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'points_type_id' => $transaction->points_type_id,
            'points_type_name' => $pointsType ? $pointsType->name : '',
            'points_type_unit' => $pointsType ? $pointsType->unit : '',
            'amount' => (int) $transaction->amount,
            'balance_before' => (int) $transaction->balance_before,
            'balance_after' => (int) $transaction->balance_after,
            'change_type' => $transaction->change_type,
            'source' => $transaction->source,
            'source_name' => $this->getSourceName($transaction->source),
            'source_id' => $transaction->source_id,
            'description' => $transaction->description,
            'create_time' => $transaction->create_time ? $transaction->create_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 将 source 映射为可读名称
     * 优先从来源渠道表查找，其次从积分规则表查找，兜底自动创建渠道
     */
    protected function getSourceName(string $source): string
    {
        // 从来源渠道表查找
        $channel = SourceChannel::where('code', $source)->where('status', 1)->first();
        if ($channel) {
            return $channel->name;
        }

        // 兼容 points_rule. 前缀的旧数据，从积分规则表查找
        $event = $source;
        if (str_starts_with($source, 'points_rule.')) {
            $event = substr($source, strlen('points_rule.'));
        }
        if ($event !== $source) {
            $channel = SourceChannel::where('code', $event)->where('status', 1)->first();
            if ($channel) {
                return $channel->name;
            }
        }

        $rule = PointsRule::where('event', $event)->first();
        if ($rule) {
            // 自动创建渠道，后续直接查表
            $this->autoCreateChannel($source, $rule->name);
            return $rule->name;
        }

        // 自动创建渠道，使用 source 作为默认名称
        $this->autoCreateChannel($source, $source);
        return $source;
    }

    /**
     * 自动创建来源渠道（安全兜底，防止注册遗漏）
     */
    protected function autoCreateChannel(string $code, string $name): void
    {
        try {
            if (!SourceChannel::where('code', $code)->exists()) {
                // 从 code 中提取 app_id（取第一个点之前的部分）
                $appId = str_contains($code, '.') ? explode('.', $code)[0] : 'system';

                SourceChannel::create([
                    'code' => $code,
                    'name' => $name,
                    'app_id' => $appId,
                    'description' => '自动创建',
                    'status' => 1,
                ]);
            }
        } catch (\Throwable $e) {
            // 自动创建失败不影响主流程
        }
    }
}
