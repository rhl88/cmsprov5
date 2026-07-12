<?php

namespace App\Apps\CmsproAidev\Services;

use App\Apps\CmsproAidev\Models\ModelConfig;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ModelService
{
    /**
     * 获取所有启用的模型配置（列表展示，脱敏 API Key）
     */
    public function list(): array
    {
        return ModelConfig::where('status', 1)
            ->orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($model) {
                return [
                    'id' => $model->id,
                    'name' => $model->name,
                    'provider' => $model->provider,
                    'api_base' => $model->api_base,
                    'model' => $model->model,
                    'max_tokens' => $model->max_tokens,
                    'temperature' => $model->temperature,
                    'supports_vision' => $model->supports_vision,
                    'is_default' => $model->is_default,
                    'status' => $model->status,
                    'has_api_key' => !empty($model->api_key),
                    'create_time' => $model->create_time,
                ];
            })
            ->toArray();
    }

    /**
     * 获取所有模型（含禁用，用于管理页）
     */
    public function listAll(): array
    {
        return ModelConfig::orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function ($model) {
                return [
                    'id' => $model->id,
                    'name' => $model->name,
                    'provider' => $model->provider,
                    'api_base' => $model->api_base,
                    'model' => $model->model,
                    'max_tokens' => $model->max_tokens,
                    'temperature' => $model->temperature,
                    'supports_vision' => $model->supports_vision,
                    'is_default' => $model->is_default,
                    'status' => $model->status,
                    'has_api_key' => !empty($model->api_key),
                    'create_time' => $model->create_time,
                ];
            })
            ->toArray();
    }

    /**
     * 查找模型（含解密 API Key）
     */
    public function find(int $id): ?ModelConfig
    {
        return ModelConfig::find($id);
    }

    /**
     * 创建模型配置
     */
    public function create(array $data): ModelConfig
    {
        DB::beginTransaction();
        try {
            $model = new ModelConfig();
            $model->name = $data['name'];
            $model->provider = $data['provider'] ?? 'openai';
            $model->api_base = $data['api_base'] ?? null;
            $model->model = $data['model'];
            $model->max_tokens = $data['max_tokens'] ?? 4000;
            $model->temperature = $data['temperature'] ?? 0.7;
            $model->supports_vision = $data['supports_vision'] ?? 0;
            $model->status = $data['status'] ?? 1;

            if (!empty($data['api_key'])) {
                $model->setEncryptedApiKey($data['api_key']);
            }

            $model->save();

            if (!empty($data['is_default'])) {
                $this->setDefault($model->id);
            }

            DB::commit();
            return $model;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('创建模型配置失败', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 更新模型配置
     */
    public function update(int $id, array $data): bool
    {
        $model = ModelConfig::find($id);
        if (!$model) {
            return false;
        }

        DB::beginTransaction();
        try {
            $model->name = $data['name'] ?? $model->name;
            $model->provider = $data['provider'] ?? $model->provider;
            $model->api_base = $data['api_base'] ?? $model->api_base;
            $model->model = $data['model'] ?? $model->model;
            $model->max_tokens = $data['max_tokens'] ?? $model->max_tokens;
            $model->temperature = $data['temperature'] ?? $model->temperature;
            $model->supports_vision = $data['supports_vision'] ?? $model->supports_vision;
            $model->status = $data['status'] ?? $model->status;

            if (isset($data['api_key']) && $data['api_key'] !== '') {
                $model->setEncryptedApiKey($data['api_key']);
            }

            $model->save();

            if (!empty($data['is_default'])) {
                $this->setDefault($id);
            }

            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('更新模型配置失败', ['id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 删除模型配置
     */
    public function delete(int $id): bool
    {
        $model = ModelConfig::find($id);
        if (!$model) {
            return false;
        }
        return $model->delete();
    }

    /**
     * 设为默认模型（取消其他默认）
     */
    public function setDefault(int $id): bool
    {
        DB::beginTransaction();
        try {
            ModelConfig::where('is_default', 1)->update(['is_default' => 0]);
            ModelConfig::where('id', $id)->update(['is_default' => 1]);
            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('设置默认模型失败', ['id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 获取默认模型
     */
    public function getDefault(): ?ModelConfig
    {
        return ModelConfig::where('is_default', 1)->where('status', 1)->first()
            ?? ModelConfig::where('status', 1)->first();
    }
}
