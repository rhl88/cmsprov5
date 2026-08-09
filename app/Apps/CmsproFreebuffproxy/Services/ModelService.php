<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\FreebuffModel;
use Illuminate\Support\Facades\Log;

/**
 * 模型列表管理服务
 *
 * 职责：模型列表 CRUD、从云端刷新、OpenAI 兼容格式输出、别名映射
 */
class ModelService
{
    protected FreebuffApiClient $client;
    protected AccountService $accountService;

    public function __construct(FreebuffApiClient $client, AccountService $accountService)
    {
        $this->client = $client;
        $this->accountService = $accountService;
    }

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

    /**
     * 从云端刷新模型列表并更新本地缓存
     *
     * 使用一个可用账号的 token 调用云端会话状态接口，提取 rateLimitsByModel 的模型列表。
     * 已存在的模型保留用户编辑的别名（model_name），仅更新其他字段。
     *
     * @return array{success: bool, count: int, message: string}
     */
    public function refreshModels(): array
    {
        $account = $this->accountService->getAvailableAccount();
        if (!$account) {
            return ['success' => false, 'count' => 0, 'message' => '无可用 Freebuff 账号，请先在账号管理中添加'];
        }

        try {
            $models = $this->client->getModels($account->token);

            $count = 0;
            foreach ($models as $model) {
                $modelId = $model['model_id'] ?? null;
                if (!$modelId) {
                    continue;
                }

                $existing = FreebuffModel::where('model_id', $modelId)->first();

                // model_name 作为对外别名：已存在模型保留用户编辑值，新模型默认取 model_id 最后一段
                if ($existing && !empty($existing->model_name)) {
                    $modelName = $existing->model_name;
                } else {
                    $modelName = $this->shortenModelId($modelId);
                }

                FreebuffModel::updateOrCreate(
                    ['model_id' => $modelId],
                    [
                        'model_name' => $modelName,
                        'provider'   => 'freebuff',
                        'is_active'  => 1,
                        'sort'       => 0,
                    ]
                );
                $count++;
            }

            Log::info('[Freebuffproxy] 模型列表刷新成功', ['count' => $count, 'account_id' => $account->id]);

            return ['success' => true, 'count' => $count, 'message' => "成功刷新 {$count} 个模型"];
        } catch (FreebuffApiException $e) {
            Log::error('[Freebuffproxy] 模型列表刷新失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'count' => 0, 'message' => '刷新失败：' . $e->getMessage()];
        }
    }

    /**
     * 将 model_id 缩短为简短别名（取最后一段斜杠后的部分）
     * 例：deepseek/deepseek-v4-flash → deepseek-v4-flash
     */
    protected function shortenModelId(string $modelId): string
    {
        $parts = explode('/', $modelId);
        $short = end($parts);
        return $short !== false && $short !== '' ? $short : $modelId;
    }
}
