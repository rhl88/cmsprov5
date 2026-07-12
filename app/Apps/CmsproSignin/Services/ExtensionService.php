<?php

namespace App\Apps\CmsproSignin\Services;

use App\Apps\CmsproSignin\Models\SignInExtension;
use App\Http\Responses\ApiResponse;

class ExtensionService
{
    /**
     * 获取拓展列表
     */
    public function getList(array $params): array
    {
        $query = SignInExtension::query();

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($extension) {
            return $this->formatExtension($extension);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取所有拓展（下拉选择用）
     */
    public function getAll(): array
    {
        return SignInExtension::orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    /**
     * 获取拓展详情
     */
    public function show(int $id): array
    {
        $extension = SignInExtension::find($id);
        if (!$extension) {
            return ApiResponse::error(40401, '拓展不存在');
        }

        return ApiResponse::success($this->formatExtension($extension));
    }

    /**
     * 更新拓展
     */
    public function update(int $id, array $data): array
    {
        $extension = SignInExtension::find($id);
        if (!$extension) {
            return ApiResponse::error(40401, '拓展不存在');
        }

        $extension->update($data);

        return ApiResponse::success($this->formatExtension($extension), '更新成功');
    }

    /**
     * 更新拓展状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $extension = SignInExtension::find($id);
        if (!$extension) {
            return ApiResponse::error(40401, '拓展不存在');
        }

        $extension->update(['status' => $status]);

        return ApiResponse::success($extension, '状态更新成功');
    }

    /**
     * 格式化拓展数据
     */
    protected function formatExtension(SignInExtension $extension): array
    {
        return [
            'id' => $extension->id,
            'code' => $extension->code,
            'name' => $extension->name,
            'description' => $extension->description,
            'type' => $extension->type,
            'config' => $extension->config,
            'sort' => $extension->sort,
            'status' => $extension->status->value,
            'create_time' => $extension->create_time ? $extension->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $extension->update_time ? $extension->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
