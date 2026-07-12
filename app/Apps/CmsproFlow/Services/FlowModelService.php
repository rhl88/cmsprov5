<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\FlowModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 工作流 AI 模型配置服务
 *
 * 模型分两类：
 *  - 系统模型：user_id = 0，由后台配置，全体用户可选用；
 *  - 用户模型：user_id > 0，由用户自行配置，仅本人可选用。
 *
 * 默认模型在「系统模型」与「用户模型」两个作用域内各自独立维护。
 */
class FlowModelService
{
    /** 系统模型的 user_id 标识 */
    public const SYSTEM_USER_ID = 0;

    /**
     * 列出指定作用域下的模型（脱敏，用于管理页 / 下拉）
     *
     * @param int  $userId      作用域用户ID（0=系统模型）
     * @param bool $onlyEnabled 是否仅返回启用的模型
     */
    public function listByScope(int $userId, bool $onlyEnabled = false): array
    {
        $query = FlowModel::where('user_id', $userId);
        if ($onlyEnabled) {
            $query->where('status', 1);
        }

        return $query->orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (FlowModel $model) => $this->present($model))
            ->toArray();
    }

    /**
     * 供设计器下拉选择的可用模型列表：系统模型 + 当前用户模型（均启用）
     */
    public function optionsForUser(int $userId): array
    {
        $models = FlowModel::whereIn('user_id', [self::SYSTEM_USER_ID, $userId])
            ->where('status', 1)
            ->orderBy('user_id', 'asc')
            ->orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->get();

        return $models->map(function (FlowModel $model) {
            return [
                'id' => $model->id,
                'name' => $model->name,
                'scope' => $model->isSystem() ? 'system' : 'user',
                'scope_label' => $model->isSystem() ? '系统模型' : '我的模型',
                'provider' => $model->provider,
                'model' => $model->model,
                'is_default' => $model->is_default,
            ];
        })->toArray();
    }

    /**
     * 查找模型（不脱敏，供内部使用）
     */
    public function find(int $id): ?FlowModel
    {
        return FlowModel::find($id);
    }

    /**
     * 查找指定作用域下的模型（用于用户 / 后台校验归属）
     */
    public function findInScope(int $id, int $userId): ?FlowModel
    {
        return FlowModel::where('id', $id)->where('user_id', $userId)->first();
    }

    /**
     * 创建模型配置
     *
     * @param int   $userId 作用域用户ID（0=系统模型）
     * @param array $data   name/provider/api_base/model/max_tokens/temperature/api_key/status/is_default
     */
    public function create(int $userId, array $data): FlowModel
    {
        DB::beginTransaction();
        try {
            $model = new FlowModel();
            $model->user_id = $userId;
            $model->name = $data['name'];
            $model->provider = $data['provider'] ?? 'openai';
            $model->api_base = $data['api_base'] ?? null;
            $model->model = $data['model'];
            $model->max_tokens = (int) ($data['max_tokens'] ?? 4096);
            $model->temperature = (float) ($data['temperature'] ?? 0.7);
            $model->status = isset($data['status']) ? (int) $data['status'] : 1;
            $model->is_default = 0;

            if (!empty($data['api_key'])) {
                $model->setEncryptedApiKey($data['api_key']);
            }

            $model->save();

            if (!empty($data['is_default'])) {
                $this->setDefault($model->id, $userId);
            }

            DB::commit();
            return $model;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('创建工作流AI模型失败', ['user_id' => $userId, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 更新模型配置（限定作用域，防止越权）
     *
     * @param int $id     模型ID
     * @param int $userId 作用域用户ID（0=系统模型）
     */
    public function update(int $id, int $userId, array $data): bool
    {
        $model = $this->findInScope($id, $userId);
        if (!$model) {
            return false;
        }

        DB::beginTransaction();
        try {
            $model->name = $data['name'] ?? $model->name;
            $model->provider = $data['provider'] ?? $model->provider;
            $model->api_base = array_key_exists('api_base', $data) ? $data['api_base'] : $model->api_base;
            $model->model = $data['model'] ?? $model->model;
            $model->max_tokens = isset($data['max_tokens']) ? (int) $data['max_tokens'] : $model->max_tokens;
            $model->temperature = isset($data['temperature']) ? (float) $data['temperature'] : $model->temperature;
            $model->status = isset($data['status']) ? (int) $data['status'] : $model->status;

            // api_key 为空表示不修改（保留原密钥）
            if (isset($data['api_key']) && $data['api_key'] !== '') {
                $model->setEncryptedApiKey($data['api_key']);
            }

            $model->save();

            if (!empty($data['is_default'])) {
                $this->setDefault($id, $userId);
            }

            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('更新工作流AI模型失败', ['id' => $id, 'user_id' => $userId, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 删除模型配置（限定作用域）
     */
    public function delete(int $id, int $userId): bool
    {
        $model = $this->findInScope($id, $userId);
        if (!$model) {
            return false;
        }
        return (bool) $model->delete();
    }

    /**
     * 设为默认模型（仅在同一作用域内取消其他默认）
     */
    public function setDefault(int $id, int $userId): bool
    {
        $model = $this->findInScope($id, $userId);
        if (!$model) {
            return false;
        }

        DB::beginTransaction();
        try {
            FlowModel::where('user_id', $userId)->where('is_default', 1)->update(['is_default' => 0]);
            FlowModel::where('id', $id)->update(['is_default' => 1]);
            DB::commit();
            return true;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('设置默认工作流AI模型失败', ['id' => $id, 'user_id' => $userId, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 解析用户可用的模型凭证（供 AI 调用）
     *
     * 优先级：
     *  1. 指定的 modelId（须属于该用户或系统模型，且启用）
     *  2. 用户默认模型 → 用户任一启用模型
     *  3. 系统默认模型 → 系统任一启用模型
     *
     * @param int      $userId  当前用户ID
     * @param int|null $modelId 用户在设计器中选择的模型ID（可选）
     * @return FlowModel|null    可用模型，无则返回 null
     */
    public function resolveForUser(int $userId, ?int $modelId = null): ?FlowModel
    {
        if ($modelId) {
            $model = FlowModel::where('id', $modelId)
                ->whereIn('user_id', [self::SYSTEM_USER_ID, $userId])
                ->where('status', 1)
                ->first();
            if ($model) {
                return $model;
            }
        }

        // 用户默认 → 用户任一
        $userModel = FlowModel::where('user_id', $userId)->where('status', 1)
            ->orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->first();
        if ($userModel) {
            return $userModel;
        }

        // 系统默认 → 系统任一
        return FlowModel::where('user_id', self::SYSTEM_USER_ID)->where('status', 1)
            ->orderBy('is_default', 'desc')
            ->orderBy('id', 'asc')
            ->first();
    }

    /**
     * 脱敏输出单个模型（管理页 / 下拉用）
     */
    protected function present(FlowModel $model): array
    {
        return [
            'id' => $model->id,
            'user_id' => $model->user_id,
            'name' => $model->name,
            'provider' => $model->provider,
            'api_base' => $model->api_base,
            'model' => $model->model,
            'max_tokens' => $model->max_tokens,
            'temperature' => $model->temperature,
            'is_default' => $model->is_default,
            'status' => $model->status,
            'has_api_key' => !empty($model->api_key),
            'create_time' => optional($model->create_time)->format('Y-m-d H:i:s'),
        ];
    }
}
