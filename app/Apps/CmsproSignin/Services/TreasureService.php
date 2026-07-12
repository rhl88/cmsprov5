<?php

namespace App\Apps\CmsproSignin\Services;

use App\Apps\CmsproSignin\Models\SignInTreasure;
use App\Http\Responses\ApiResponse;

class TreasureService
{
    /**
     * 获取宝箱配置列表
     */
    public function getList(array $params): array
    {
        $query = SignInTreasure::query();

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($treasure) {
            return $this->formatTreasure($treasure);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取所有启用的宝箱配置
     */
    public function getAll(): array
    {
        return SignInTreasure::where('status', 1)
            ->orderBy('sort')
            ->get()
            ->toArray();
    }

    /**
     * 创建宝箱配置
     */
    public function store(array $data): array
    {
        $treasure = SignInTreasure::create($data);

        return ApiResponse::success($this->formatTreasure($treasure), '创建成功');
    }

    /**
     * 获取宝箱详情
     */
    public function show(int $id): array
    {
        $treasure = SignInTreasure::find($id);
        if (!$treasure) {
            return ApiResponse::error(40401, '宝箱配置不存在');
        }

        return ApiResponse::success($this->formatTreasure($treasure));
    }

    /**
     * 更新宝箱配置
     */
    public function update(int $id, array $data): array
    {
        $treasure = SignInTreasure::find($id);
        if (!$treasure) {
            return ApiResponse::error(40401, '宝箱配置不存在');
        }

        $treasure->update($data);

        return ApiResponse::success($this->formatTreasure($treasure), '更新成功');
    }

    /**
     * 删除宝箱配置
     */
    public function destroy(int $id): array
    {
        $treasure = SignInTreasure::find($id);
        if (!$treasure) {
            return ApiResponse::error(40401, '宝箱配置不存在');
        }

        $treasure->delete();

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 更新宝箱状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $treasure = SignInTreasure::find($id);
        if (!$treasure) {
            return ApiResponse::error(40401, '宝箱配置不存在');
        }

        $treasure->update(['status' => $status]);

        return ApiResponse::success($treasure, '状态更新成功');
    }

    /**
     * 格式化宝箱数据
     */
    protected function formatTreasure(SignInTreasure $treasure): array
    {
        return [
            'id' => $treasure->id,
            'name' => $treasure->name,
            'min_points' => $treasure->min_points,
            'max_points' => $treasure->max_points,
            'probability' => (float) $treasure->probability,
            'points_type_id' => $treasure->points_type_id,
            'sort' => $treasure->sort,
            'status' => $treasure->status->value,
            'create_time' => $treasure->create_time ? $treasure->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $treasure->update_time ? $treasure->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
