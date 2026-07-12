<?php

namespace App\Apps\CmsproOpencode\Services;

use App\Apps\CmsproOpencode\Models\ModelAlias;

class ModelAliasService
{
    /**
     * 将显示名解析为真实模型名
     * 如果 display_name 在别名表中有记录，返回对应的 model_name；否则返回原值
     */
    public function resolveModel(string $displayName): string
    {
        $alias = ModelAlias::where('display_name', $displayName)
            ->where('status', 1)
            ->first();

        return $alias ? $alias->model_name : $displayName;
    }

    /**
     * 获取模型列表（含别名映射）
     * 有别名时使用 display_name，无别名时使用原始 model_name
     */
    public function getModelList(): array
    {
        // 上游支持的原始模型列表
        $originalModels = TranslationService::ZEN_API_MODELS;

        // 获取所有启用的别名
        $aliases = ModelAlias::where('status', 1)
            ->orderBy('sort_order', 'desc')
            ->get()
            ->keyBy('model_name');

        $models = [];
        foreach ($originalModels as $modelName) {
            $alias = $aliases->get($modelName);
            $models[] = [
                'id' => $alias ? $alias->display_name : $modelName,
                'real_model' => $modelName,
                'object' => 'model',
                'created' => time(),
                'owned_by' => 'opencode',
            ];
        }

        return $models;
    }

    /**
     * 获取所有别名配置
     */
    public function getAllAliases(): array
    {
        return ModelAlias::orderBy('sort_order', 'desc')
            ->orderBy('id', 'asc')
            ->get()
            ->toArray();
    }

    /**
     * 新增别名
     */
    public function createAlias(string $modelName, string $displayName, int $sortOrder = 0): ModelAlias
    {
        return ModelAlias::create([
            'model_name' => $modelName,
            'display_name' => $displayName,
            'sort_order' => $sortOrder,
            'status' => 1,
        ]);
    }

    /**
     * 更新别名
     */
    public function updateAlias(int $id, array $data): ?ModelAlias
    {
        $alias = ModelAlias::find($id);
        if (!$alias) {
            return null;
        }

        $alias->update($data);
        return $alias;
    }

    /**
     * 删除别名
     */
    public function deleteAlias(int $id): bool
    {
        $alias = ModelAlias::find($id);
        if (!$alias) {
            return false;
        }

        $alias->delete();
        return true;
    }

    /**
     * 切换别名启用/禁用
     */
    public function toggleAlias(int $id): ?ModelAlias
    {
        $alias = ModelAlias::find($id);
        if (!$alias) {
            return null;
        }

        $alias->status = $alias->status ? 0 : 1;
        $alias->save();
        return $alias;
    }
}
