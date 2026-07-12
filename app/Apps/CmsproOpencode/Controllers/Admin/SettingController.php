<?php

namespace App\Apps\CmsproOpencode\Controllers\Admin;

use App\Apps\CmsproOpencode\Services\ModelAliasService;
use App\Apps\CmsproOpencode\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SettingController extends Controller
{
    protected SettingService $settingService;
    protected ModelAliasService $modelAliasService;

    public function __construct()
    {
        $this->settingService = new SettingService();
        $this->modelAliasService = new ModelAliasService();
    }

    public function index()
    {
        $dbSettings = $this->settingService->getAll();

        // 优先使用数据库配置，回退到 config 配置
        $proxyPrefix = $dbSettings['proxy_prefix'] ?? config('apps.cmspro.opencode.proxy_prefix', 'api/opencode/v1');
        $proxyApiKey = $dbSettings['proxy_api_key'] ?? config('apps.cmspro.opencode.proxy_api_key', '');
        $logEnabled = filter_var($dbSettings['log_enabled'] ?? config('apps.cmspro.opencode.log_enabled', false), FILTER_VALIDATE_BOOLEAN);
        $debugEnabled = filter_var($dbSettings['debug_enabled'] ?? config('apps.cmspro.opencode.debug_enabled', false), FILTER_VALIDATE_BOOLEAN);

        $aliases = $this->modelAliasService->getAllAliases();
        $models = \App\Apps\CmsproOpencode\Services\TranslationService::ZEN_API_MODELS;

        return view('cmspro.opencode::Admin.setting', compact(
            'proxyPrefix', 'proxyApiKey', 'logEnabled', 'debugEnabled', 'aliases', 'models'
        ));
    }

    public function save(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'proxy_prefix' => 'nullable|string|max:100',
            'proxy_api_key' => 'nullable|string|max:255',
            'log_enabled' => 'nullable|in:0,1,true,false,on,off',
            'debug_enabled' => 'nullable|in:0,1,true,false,on,off',
        ]);

        if (isset($validated['log_enabled'])) {
            $validated['log_enabled'] = in_array($validated['log_enabled'], ['1', 'true', 'on'], true) ? 'true' : 'false';
        }
        if (isset($validated['debug_enabled'])) {
            $validated['debug_enabled'] = in_array($validated['debug_enabled'], ['1', 'true', 'on'], true) ? 'true' : 'false';
        }

        foreach ($validated as $key => $value) {
            $this->settingService->set($key, $value);
        }

        // 同步更新运行时 config
        foreach ($validated as $key => $value) {
            config(['apps.cmspro.opencode.' . $key => $value]);
        }

        return response()->json([
            'success' => true,
            'message' => '配置已保存',
        ]);
    }

    /**
     * 新增模型别名
     */
    public function createAlias(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_name' => 'required|string|max:100',
            'display_name' => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        try {
            $alias = $this->modelAliasService->createAlias(
                $validated['model_name'],
                $validated['display_name'],
                (int) ($validated['sort_order'] ?? 0)
            );
            return response()->json(['success' => true, 'message' => '别名已添加', 'data' => $alias]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => '添加失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 更新模型别名
     */
    public function updateAlias(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'model_name' => 'nullable|string|max:100',
            'display_name' => 'nullable|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $alias = $this->modelAliasService->updateAlias($id, array_filter($validated, fn($v) => $v !== null));
        if (!$alias) {
            return response()->json(['success' => false, 'message' => '别名不存在'], 404);
        }

        return response()->json(['success' => true, 'message' => '别名已更新', 'data' => $alias]);
    }

    /**
     * 删除模型别名
     */
    public function deleteAlias(int $id): JsonResponse
    {
        $result = $this->modelAliasService->deleteAlias($id);
        if (!$result) {
            return response()->json(['success' => false, 'message' => '别名不存在'], 404);
        }

        return response()->json(['success' => true, 'message' => '别名已删除']);
    }

    /**
     * 切换模型别名启用/禁用
     */
    public function toggleAlias(int $id): JsonResponse
    {
        $alias = $this->modelAliasService->toggleAlias($id);
        if (!$alias) {
            return response()->json(['success' => false, 'message' => '别名不存在'], 404);
        }

        return response()->json(['success' => true, 'message' => '状态已切换', 'data' => $alias]);
    }
}
