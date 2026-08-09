<?php

namespace App\Apps\CmsproFreebuffproxy\Controllers\Admin;

use App\Apps\CmsproFreebuffproxy\Models\FreebuffModel;
use App\Apps\CmsproFreebuffproxy\Services\ModelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ModelController extends Controller
{
    protected ModelService $modelService;

    public function __construct()
    {
        $this->modelService = app(ModelService::class);
    }

    /**
     * 模型列表页
     */
    public function index()
    {
        return view('cmspro.freebuffproxy::Admin.models.index');
    }

    /**
     * 从云端刷新模型列表
     */
    public function refresh(): JsonResponse
    {
        $result = $this->modelService->refreshModels();
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * 编辑模型表单页
     */
    public function edit(int $id)
    {
        $model = FreebuffModel::findOrFail($id);
        return view('cmspro.freebuffproxy::Admin.models.form', compact('model'));
    }

    /**
     * 模型列表数据（AJAX）
     */
    public function list(Request $request): JsonResponse
    {
        $page = (int) $request->get('page', 1);
        $perPage = (int) min($request->get('per_page', 20), 100);
        $keyword = trim((string) $request->get('keyword', ''));

        $query = FreebuffModel::query();
        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('model_id', 'like', "%{$keyword}%")
                  ->orWhere('model_name', 'like', "%{$keyword}%");
            });
        }

        $total = $query->count();
        $items = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->forPage($page, $perPage)
            ->get();

        return response()->json([
            'items'      => $items,
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ]);
    }

    /**
     * 切换模型启用状态
     */
    public function toggle(int $id): JsonResponse
    {
        $success = $this->modelService->toggleActive($id);
        if (!$success) {
            return response()->json(['success' => false, 'message' => '模型不存在'], 404);
        }
        return response()->json(['success' => true, 'message' => '状态已切换']);
    }

    /**
     * 更新模型信息
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $model = FreebuffModel::findOrFail($id);

        $validated = $request->validate([
            'model_name' => 'required|string|max:100',
            'sort'       => 'nullable|integer|min:0',
            'is_active'  => 'nullable|integer|in:0,1',
        ]);

        $modelName = trim($validated['model_name']);
        if ($modelName === '') {
            return response()->json(['success' => false, 'message' => '模型名称不能为空'], 422);
        }

        $exists = FreebuffModel::where('model_name', $modelName)
            ->where('id', '!=', $id)
            ->exists();
        if ($exists) {
            return response()->json(['success' => false, 'message' => '模型名称已存在，请使用其他名称（别名不可重复）'], 422);
        }

        $updateData = ['model_name' => $modelName];
        if (isset($validated['sort'])) {
            $updateData['sort'] = $validated['sort'];
        }
        if (isset($validated['is_active'])) {
            $updateData['is_active'] = $validated['is_active'];
        }

        $model->update($updateData);

        return response()->json(['success' => true, 'message' => '模型已更新']);
    }
}
