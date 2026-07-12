<?php

namespace App\Apps\Points\Services;

use App\Apps\Points\Models\PointsRule;
use App\Apps\Points\Models\PointsType;
use App\Apps\Points\Models\Transaction;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RuleService
{
    /**
     * 触发积分规则事件
     *
     * @param string $event 事件代码，如 topic.create
     * @param int $userId 用户ID
     * @param string $sourceId 来源关联ID（可选）
     * @return array ['success' => bool, 'message' => string]
     */
    public function triggerEvent(string $event, int $userId, string $sourceId = ''): array
    {
        $rule = PointsRule::where('event', $event)->first();

        if (!$rule) {
            return ['success' => false, 'message' => '规则不存在'];
        }

        if (!$rule->status->value) {
            return ['success' => false, 'message' => '规则已禁用'];
        }

        // 检查每日上限
        if ($rule->daily_limit > 0) {
            $todayCount = $this->getTodayTriggerCount($rule->id, $userId);
            if ($todayCount >= $rule->daily_limit) {
                return ['success' => false, 'message' => '已达每日上限'];
            }
        }

        // 检查触发间隔
        if ($rule->interval_seconds > 0) {
            $lastTriggerTime = $this->getLastTriggerTime($rule->id, $userId);
            if ($lastTriggerTime) {
                $elapsed = now()->diffInSeconds($lastTriggerTime);
                if ($elapsed < $rule->interval_seconds) {
                    return ['success' => false, 'message' => '操作过于频繁'];
                }
            }
        }

        // 执行积分变动
        $accountService = app(AccountService::class);
        $source = $event;
        $description = $rule->description ?: $rule->name;

        try {
            if ($rule->amount > 0) {
                $accountService->earn(
                    $userId,
                    $rule->points_type_id,
                    $rule->amount,
                    $source,
                    $sourceId,
                    $description
                );
            } elseif ($rule->amount < 0) {
                $accountService->deduct(
                    $userId,
                    $rule->points_type_id,
                    abs($rule->amount),
                    $source,
                    $sourceId,
                    $description
                );
            }

            return ['success' => true, 'message' => '积分变动成功'];
        } catch (\RuntimeException $e) {
            Log::warning('积分规则触发失败', [
                'event' => $event,
                'user_id' => $userId,
                'rule_id' => $rule->id,
                'error' => $e->getMessage(),
            ]);

            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * 获取规则列表（后台管理）
     */
    public function getList(array $params): array
    {
        $query = PointsRule::with('pointsType');

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                  ->orWhere('event', 'like', "%{$params['keyword']}%");
            });
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($rule) {
            return $this->formatRule($rule);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取所有启用的规则（下拉选择用）
     */
    public function getAll(): array
    {
        return PointsRule::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    /**
     * 创建规则
     */
    public function store(array $data): array
    {
        $this->validateEvent($data['event']);

        $type = PointsType::find($data['points_type_id']);
        if (!$type) {
            return ApiResponse::error(40001, '积分类型不存在');
        }

        $rule = PointsRule::create($data);

        return ApiResponse::success($this->formatRule($rule->load('pointsType')), '创建成功');
    }

    /**
     * 获取规则详情
     */
    public function show(int $id): array
    {
        $rule = PointsRule::with('pointsType')->find($id);
        if (!$rule) {
            return ApiResponse::error(40401, '规则不存在');
        }

        return ApiResponse::success($this->formatRule($rule));
    }

    /**
     * 更新规则
     */
    public function update(int $id, array $data): array
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return ApiResponse::error(40401, '规则不存在');
        }

        if (isset($data['event']) && $data['event'] !== $rule->event) {
            return ApiResponse::error(40001, '不允许修改事件代码');
        }

        if (isset($data['points_type_id'])) {
            $type = PointsType::find($data['points_type_id']);
            if (!$type) {
                return ApiResponse::error(40001, '积分类型不存在');
            }
        }

        $rule->update($data);

        return ApiResponse::success($this->formatRule($rule->load('pointsType')), '更新成功');
    }

    /**
     * 删除规则
     */
    public function destroy(int $id): array
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return ApiResponse::error(40401, '规则不存在');
        }

        $rule->delete();

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 批量删除规则
     */
    public function batchDestroy(array $ids): array
    {
        $count = PointsRule::whereIn('id', $ids)->delete();

        return ApiResponse::success(null, "成功删除{$count}条规则");
    }

    /**
     * 更新规则状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $rule = PointsRule::find($id);
        if (!$rule) {
            return ApiResponse::error(40401, '规则不存在');
        }

        $rule->update(['status' => $status]);

        return ApiResponse::success($rule, '状态更新成功');
    }

    /**
     * 验证事件代码格式和唯一性
     */
    protected function validateEvent(string $event): void
    {
        if (!preg_match('/^[a-z][a-z0-9._]*$/', $event)) {
            throw new \InvalidArgumentException('事件代码只能包含小写字母、数字、点和下划线，且以字母开头');
        }

        if (PointsRule::where('event', $event)->exists()) {
            throw new \InvalidArgumentException('该事件代码已存在');
        }
    }

    /**
     * 注册单条积分规则（供外部应用调用）
     * 如果该 event 已存在则跳过，不重复创建
     *
     * @param string $event 事件代码，如 topic.create
     * @param string $name 规则名称，如 发帖奖励
     * @param int $pointsTypeId 积分类型ID
     * @param int $amount 积分变动值，正数增加负数扣减
     * @param array $options 可选参数 [daily_limit, interval_seconds, description, sort, status]
     * @return PointsRule 创建的规则或已存在的规则
     */
    public function registerRule(string $event, string $name, int $pointsTypeId, int $amount, array $options = []): PointsRule
    {
        $existing = PointsRule::where('event', $event)->first();
        if ($existing) {
            return $existing;
        }

        return PointsRule::create([
            'name' => $name,
            'event' => $event,
            'points_type_id' => $pointsTypeId,
            'amount' => $amount,
            'daily_limit' => $options['daily_limit'] ?? 0,
            'interval_seconds' => $options['interval_seconds'] ?? 0,
            'description' => $options['description'] ?? '',
            'sort' => $options['sort'] ?? 0,
            'status' => $options['status'] ?? 1,
        ]);
    }

    /**
     * 批量注册积分规则（供外部应用在安装/初始化时调用）
     *
     * @param array $rules 规则数组，每项格式：
     *   ['event' => 'topic.create', 'name' => '发帖奖励', 'points_type_id' => 1, 'amount' => 5, ...]
     * @return int 实际创建的规则数量
     */
    public function registerRules(array $rules): int
    {
        $created = 0;

        foreach ($rules as $rule) {
            $existing = PointsRule::where('event', $rule['event'])->first();
            if ($existing) {
                continue;
            }

            PointsRule::create([
                'name' => $rule['name'],
                'event' => $rule['event'],
                'points_type_id' => $rule['points_type_id'],
                'amount' => $rule['amount'],
                'daily_limit' => $rule['daily_limit'] ?? 0,
                'interval_seconds' => $rule['interval_seconds'] ?? 0,
                'description' => $rule['description'] ?? '',
                'sort' => $rule['sort'] ?? 0,
                'status' => $rule['status'] ?? 1,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * 获取今日该用户该规则的触发次数
     */
    protected function getTodayTriggerCount(int $ruleId, int $userId): int
    {
        $rule = PointsRule::find($ruleId);
        if (!$rule) {
            return 0;
        }

        return Transaction::where('user_id', $userId)
            ->where('points_type_id', $rule->points_type_id)
            ->where('source', $rule->event)
            ->whereDate('create_time', now()->toDateString())
            ->count();
    }

    /**
     * 获取该用户该规则最近一次触发时间
     */
    protected function getLastTriggerTime(int $ruleId, int $userId): ?string
    {
        $rule = PointsRule::find($ruleId);
        if (!$rule) {
            return null;
        }

        $transaction = Transaction::where('user_id', $userId)
            ->where('points_type_id', $rule->points_type_id)
            ->where('source', $rule->event)
            ->orderBy('create_time', 'desc')
            ->first();

        return $transaction ? $transaction->create_time : null;
    }

    /**
     * 格式化规则数据
     */
    protected function formatRule(PointsRule $rule): array
    {
        $pointsType = $rule->pointsType;

        return [
            'id' => $rule->id,
            'name' => $rule->name,
            'event' => $rule->event,
            'points_type_id' => $rule->points_type_id,
            'points_type_name' => $pointsType ? $pointsType->name : '',
            'amount' => $rule->amount,
            'daily_limit' => $rule->daily_limit,
            'interval_seconds' => $rule->interval_seconds,
            'description' => $rule->description,
            'sort' => $rule->sort,
            'status' => $rule->status->value,
            'create_time' => $rule->create_time ? $rule->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $rule->update_time ? $rule->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
