<?php

namespace App\Apps\CmsproSignin\Services;

use App\Apps\CmsproSignin\Models\SignInReward;
use App\Http\Responses\ApiResponse;

class RewardService
{
    /**
     * 获取奖励配置列表
     */
    public function getList(array $params): array
    {
        $query = SignInReward::query();

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $query->orderBy('day');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($reward) {
            return $this->formatReward($reward);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取所有启用的奖励配置
     */
    public function getAll(): array
    {
        return SignInReward::where('status', 1)
            ->orderBy('day')
            ->get()
            ->toArray();
    }

    /**
     * 创建奖励配置
     */
    public function store(array $data): array
    {
        if (SignInReward::where('day', $data['day'])->exists()) {
            return ApiResponse::error(40001, '该天数已存在奖励配置');
        }

        $reward = SignInReward::create($data);

        return ApiResponse::success($this->formatReward($reward), '创建成功');
    }

    /**
     * 获取奖励详情
     */
    public function show(int $id): array
    {
        $reward = SignInReward::find($id);
        if (!$reward) {
            return ApiResponse::error(40401, '奖励配置不存在');
        }

        return ApiResponse::success($this->formatReward($reward));
    }

    /**
     * 更新奖励配置
     */
    public function update(int $id, array $data): array
    {
        $reward = SignInReward::find($id);
        if (!$reward) {
            return ApiResponse::error(40401, '奖励配置不存在');
        }

        if (isset($data['day']) && $data['day'] !== $reward->day) {
            if (SignInReward::where('day', $data['day'])->exists()) {
                return ApiResponse::error(40001, '该天数已存在奖励配置');
            }
        }

        $reward->update($data);

        return ApiResponse::success($this->formatReward($reward), '更新成功');
    }

    /**
     * 删除奖励配置
     */
    public function destroy(int $id): array
    {
        $reward = SignInReward::find($id);
        if (!$reward) {
            return ApiResponse::error(40401, '奖励配置不存在');
        }

        $reward->delete();

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 更新奖励状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $reward = SignInReward::find($id);
        if (!$reward) {
            return ApiResponse::error(40401, '奖励配置不存在');
        }

        $reward->update(['status' => $status]);

        return ApiResponse::success($reward, '状态更新成功');
    }

    /**
     * 格式化奖励数据
     */
    protected function formatReward(SignInReward $reward): array
    {
        return [
            'id' => $reward->id,
            'day' => $reward->day,
            'points' => $reward->points,
            'points_type_id' => $reward->points_type_id,
            'sort' => $reward->sort,
            'status' => $reward->status->value,
            'create_time' => $reward->create_time ? $reward->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $reward->update_time ? $reward->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
