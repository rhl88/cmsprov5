<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\FreebuffModel;

/**
 * 模型列表管理服务
 *
 * 职责：模型列表 CRUD、OpenAI 兼容格式输出、别名映射
 */
class ModelService
{
    /**
     * 获取所有启用的模型（按 sort 排序）
     */
    public function getActiveModels()
    {
        return FreebuffModel::where('is_active', 1)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get();
    }

    /**
     * 获取 OpenAI 兼容的模型列表
     */
    public function getModelListForOpenAi(): array
    {
        return $this->getActiveModels()
            ->map(fn (FreebuffModel $model) => $model->toOpenAiObject())
            ->toArray();
    }

    /**
     * 解析模型标识（支持别名映射）
     *
     * 查找顺序：model_name → model_id → 原样返回
     */
    public function resolveModel(string $model): string
    {
        $local = FreebuffModel::where('model_name', $model)->first();
        if ($local) {
            return $local->model_id;
        }
        $local = FreebuffModel::where('model_id', $model)->first();
        if ($local) {
            return $local->model_id;
        }
        return $model;
    }

    /**
     * 切换模型启用状态
     */
    public function toggleActive(int $id): bool
    {
        $model = FreebuffModel::find($id);
        if (!$model) {
            return false;
        }
        $model->update(['is_active' => $model->is_active ? 0 : 1]);
        return true;
    }

    /**
     * 获取模型统计
     */
    public function getStatistics(): array
    {
        return [
            'total'  => FreebuffModel::count(),
            'active' => FreebuffModel::where('is_active', 1)->count(),
        ];
    }
}
