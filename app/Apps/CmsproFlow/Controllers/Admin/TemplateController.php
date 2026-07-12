<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Apps\CmsproFlow\Models\FlowTemplate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 工作流后台管理：Agent 模板库
 *
 * 管理 Text-to-Flow 的预置模板，支持分类、排序、启用/禁用。
 */
class TemplateController extends Controller
{
    /**
     * 模板列表页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.template.index');
    }

    /**
     * 模板表单页面（新增/编辑）
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::admin.template.form', ['id' => $id]);
    }

    /**
     * 模板列表数据 API
     */
    public function list(Request $request)
    {
        $query = FlowTemplate::query();

        // 支持 id 精确查询（用于表单编辑回填）
        if (!empty($request->input('id'))) {
            $query->where('id', (int) $request->input('id'));
        }
        if (!empty($request->input('name'))) {
            $query->where('name', 'like', '%' . $request->input('name') . '%');
        }
        if (!empty($request->input('category'))) {
            $query->where('category', $request->input('category'));
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $total = $query->count();
        $list = $query->orderBy('sort')
            ->orderBy('id', 'desc')
            ->offset(($page - 1) * $pageSize)
            ->limit($pageSize)
            ->get();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'items' => $list,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'page_size' => $pageSize,
                ],
            ],
        ]);
    }

    /**
     * 保存模板
     */
    public function save(Request $request)
    {
        $id = $request->input('id');
        $uniqueRule = Rule::unique('app_cmspro_flow_templates', 'alias');
        if (!empty($id)) {
            $uniqueRule->ignore($id);
        }

        $data = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'alias' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', $uniqueRule],
            'category' => 'required|string|in:' . implode(',', array_keys(FlowTemplate::categoryMap())),
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:50',
            'sort' => 'nullable|integer|min:0',
            'trigger_type' => 'nullable|json',
            'flow_definition' => 'required|json',
            'prompt_hint' => 'nullable|string',
            'params_schema' => 'nullable|json',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'name' => $data['name'],
            'alias' => $data['alias'],
            'category' => $data['category'],
            'description' => $data['description'] ?? '',
            'icon' => $data['icon'] ?? 'fa fa-cube',
            'sort' => $data['sort'] ?? 0,
            'trigger_type' => $data['trigger_type'] ?? null,
            'flow_definition' => $data['flow_definition'],
            'prompt_hint' => $data['prompt_hint'] ?? null,
            'params_schema' => $data['params_schema'] ?? null,
            'status' => $data['status'] ?? 1,
        ];

        if (!empty($data['id'])) {
            $template = FlowTemplate::findOrFail($data['id']);
            $template->update($payload);
        } else {
            $template = FlowTemplate::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $template,
        ]);
    }

    /**
     * 删除模板
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        $template = FlowTemplate::find($id);
        if (!$template) {
            return response()->json(['code' => 1, 'message' => '模板不存在']);
        }

        $template->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 切换模板状态
     */
    public function toggle(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $template = FlowTemplate::find($id);
        if (!$template) {
            return response()->json(['code' => 1, 'message' => '模板不存在']);
        }

        $template->status = $template->status === 1 ? 0 : 1;
        $template->save();

        return response()->json([
            'code' => 0,
            'message' => $template->status === 1 ? '已启用' : '已禁用',
            'data' => $template,
        ]);
    }

    /**
     * 模板分类列表（元数据）
     */
    public function categories()
    {
        $categories = [];
        foreach (FlowTemplate::categoryMap() as $key => $label) {
            $categories[] = ['key' => $key, 'label' => $label];
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $categories,
        ]);
    }
}
