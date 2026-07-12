<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Services\FlowModelService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * 用户端：AI 模型管理
 *
 * 用户可自行配置模型（user_id=当前用户），仅本人可用；
 * 设计器下拉可选用「系统模型 + 我的模型」。api_key 加密存储，脱敏返回。
 */
class ModelController extends Controller
{
    protected FlowModelService $service;

    public function __construct(FlowModelService $service)
    {
        $this->service = $service;
    }

    /**
     * 我的模型管理页面
     */
    public function index()
    {
        return view('cmspro.flow::user.model.index');
    }

    /**
     * 我的模型表单页面
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::user.model.form', ['id' => $id]);
    }

    /**
     * 我的模型列表数据 API
     */
    public function list(Request $request)
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->service->listByScope((int) $request->user()->id),
        ]);
    }

    /**
     * 我的模型详情
     */
    public function detail(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $model = $this->service->findInScope($id, (int) $request->user()->id);
        if (!$model) {
            return response()->json(['code' => 1, 'message' => '模型不存在']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'id' => $model->id,
                'name' => $model->name,
                'provider' => $model->provider,
                'api_base' => $model->api_base,
                'model' => $model->model,
                'max_tokens' => $model->max_tokens,
                'temperature' => $model->temperature,
                'is_default' => $model->is_default,
                'status' => $model->status,
                'has_api_key' => !empty($model->api_key),
                'api_key' => $model->getDecryptedApiKey(),
            ],
        ]);
    }

    /**
     * 保存我的模型（新增 / 编辑）
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'provider' => 'nullable|string|max:20',
            'api_base' => 'nullable|string|max:500',
            'model' => 'required|string|max:100',
            'api_key' => 'nullable|string|max:500',
            'max_tokens' => 'nullable|integer|min:1|max:1000000',
            'temperature' => 'nullable|numeric|min:0|max:9.99',
            'is_default' => 'nullable|integer|in:0,1',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $userId = (int) $request->user()->id;

        if (!empty($data['id'])) {
            $ok = $this->service->update((int) $data['id'], $userId, $data);
            if (!$ok) {
                return response()->json(['code' => 1, 'message' => '模型不存在或保存失败']);
            }
            return response()->json(['code' => 0, 'message' => '保存成功']);
        }

        $model = $this->service->create($userId, $data);
        return response()->json(['code' => 0, 'message' => '保存成功', 'data' => ['id' => $model->id]]);
    }

    /**
     * 删除我的模型
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if (!$this->service->delete($id, (int) $request->user()->id)) {
            return response()->json(['code' => 1, 'message' => '模型不存在']);
        }
        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 设为默认（我的模型作用域内）
     */
    public function setDefault(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if (!$this->service->setDefault($id, (int) $request->user()->id)) {
            return response()->json(['code' => 1, 'message' => '模型不存在']);
        }
        return response()->json(['code' => 0, 'message' => '已设为默认']);
    }

    /**
     * 切换启用状态
     */
    public function toggle(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $userId = (int) $request->user()->id;
        $model = $this->service->findInScope($id, $userId);
        if (!$model) {
            return response()->json(['code' => 1, 'message' => '模型不存在']);
        }

        $newStatus = $model->status === 1 ? 0 : 1;
        $this->service->update($id, $userId, ['status' => $newStatus]);

        return response()->json([
            'code' => 0,
            'message' => $newStatus === 1 ? '已启用' : '已禁用',
        ]);
    }

    /**
     * 设计器下拉：当前用户可用的模型（系统模型 + 我的模型，均启用）
     */
    public function options(Request $request)
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->service->optionsForUser((int) $request->user()->id),
        ]);
    }

    /**
     * 测试连接并拉取上游可用模型列表（供表单「测试连接获取模型」按钮调用）
     *
     * 向 {api_base}/models 发起 GET，解析为 [{id, name}]。
     * 编辑态若 api_key 留空，则从库中读取该模型已保存的密钥。
     */
    public function fetchModels(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'provider' => 'nullable|string|max:20',
            'api_base' => 'required|string|max:500',
            'api_key' => 'nullable|string|max:500',
        ]);

        $apiKey = $data['api_key'] ?? '';
        // 编辑态密钥留空：复用库中已保存的密钥
        if ($apiKey === '' && !empty($data['id'])) {
            $model = $this->service->findInScope((int) $data['id'], (int) $request->user()->id);
            if ($model) {
                $apiKey = (string) $model->getDecryptedApiKey();
            }
        }

        return $this->requestUpstreamModels($data['api_base'], $apiKey);
    }

    /**
     * 请求上游 /models 接口并解析模型列表
     */
    protected function requestUpstreamModels(string $apiBase, string $apiKey)
    {
        $baseUrl = rtrim(trim($apiBase), '/');
        if ($baseUrl === '') {
            return response()->json(['code' => 1, 'message' => 'API 地址不能为空']);
        }

        try {
            // 说明：临时关闭 TLS 校验，与 TextToFlowService 一致（当前环境 cacert 未配置）；
            // 正式环境配置 cacert.pem 后应移除 withoutVerifying()
            $response = Http::timeout(30)
                ->withoutVerifying()
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Authorization' => 'Bearer ' . $apiKey,
                ])
                ->get($baseUrl . '/models');
        } catch (\Throwable $e) {
            return response()->json(['code' => 1, 'message' => '连接上游失败：' . $e->getMessage()]);
        }

        if ($response->status() >= 400) {
            return response()->json([
                'code' => 1,
                'message' => '上游返回错误（HTTP ' . $response->status() . '）：' . mb_substr($response->body(), 0, 200),
            ]);
        }

        $models = $this->parseModelsResponse($response->body());
        if (empty($models)) {
            return response()->json(['code' => 1, 'message' => '未能从上游获取到模型列表']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['models' => $models, 'count' => count($models)],
        ]);
    }

    /**
     * 解析 OpenAI 兼容 /models 响应为 [{id, name}]
     */
    protected function parseModelsResponse(string $body): array
    {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [];
        }

        $models = [];
        foreach ($data['data'] ?? [] as $m) {
            $mid = (string) ($m['id'] ?? '');
            if ($mid !== '') {
                $models[] = [
                    'id' => $mid,
                    'name' => $mid,
                    'type' => (string) ($m['owned_by'] ?? ''),
                ];
            }
        }

        return $models;
    }
}
