<?php

namespace App\Apps\CmsproAidev\Controllers\Admin\Api;

use App\Apps\CmsproAidev\Services\ModelService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ModelApiController extends Controller
{
    public function __construct(
        protected ModelService $modelService
    ) {}

    /**
     * 模型列表（仅启用的，用于对话界面下拉）
     */
    public function index(): array
    {
        $models = $this->modelService->list();
        return ApiResponse::success($models);
    }

    /**
     * 所有模型（含禁用，用于管理页）
     */
    public function listAll(): array
    {
        $models = $this->modelService->listAll();
        return ApiResponse::success($models);
    }

    /**
     * 新建模型配置
     */
    public function store(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'provider' => 'nullable|string|in:openai,deepseek,custom',
            'api_key' => 'nullable|string|max:2000',
            'api_base' => 'nullable|string|max:500',
            'model' => 'required|string|max:100',
            'max_tokens' => 'nullable|integer|min:100',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'supports_vision' => 'nullable|integer|in:0,1',
            'is_default' => 'nullable|integer|in:0,1',
            'status' => 'nullable|integer|in:0,1',
        ]);

        try {
            $model = $this->modelService->create($request->all());
            return ApiResponse::success($model);
        } catch (\Throwable $e) {
            return ApiResponse::error(500, '创建失败：' . $e->getMessage());
        }
    }

    /**
     * 更新模型配置
     */
    public function update(Request $request, int $id): array
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'provider' => 'nullable|string|in:openai,deepseek,custom',
            'api_key' => 'nullable|string|max:2000',
            'api_base' => 'nullable|string|max:500',
            'model' => 'nullable|string|max:100',
            'max_tokens' => 'nullable|integer|min:100',
            'temperature' => 'nullable|numeric|min:0|max:2',
            'supports_vision' => 'nullable|integer|in:0,1',
            'is_default' => 'nullable|integer|in:0,1',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $result = $this->modelService->update($id, $request->all());
        if ($result) {
            return ApiResponse::success();
        }
        return ApiResponse::error(400, '更新失败');
    }

    /**
     * 删除模型配置
     */
    public function destroy(int $id): array
    {
        $result = $this->modelService->delete($id);
        if ($result) {
            return ApiResponse::success();
        }
        return ApiResponse::error(400, '删除失败');
    }

    /**
     * 设为默认模型
     */
    public function setDefault(int $id): array
    {
        $result = $this->modelService->setDefault($id);
        if ($result) {
            return ApiResponse::success();
        }
        return ApiResponse::error(400, '设置失败');
    }
}
