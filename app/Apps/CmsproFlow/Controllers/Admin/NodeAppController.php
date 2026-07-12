<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Apps\CmsproFlow\Models\NodeApp;
use App\Apps\CmsproFlow\Models\NodeAppClass;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * 工作流后台管理：节点应用库
 *
 * 管理可视化设计器中可拖拽的节点应用，按分类组织。
 * handler 字段为空表示仅桌面端支持，非空表示服务端可在线执行。
 */
class NodeAppController extends Controller
{
    /**
     * 节点应用库列表页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.node_app.index');
    }

    /**
     * 节点应用表单页面
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::admin.node_app.form', ['id' => $id]);
    }

    /**
     * 节点应用列表数据 API
     */
    public function list(Request $request)
    {
        $query = NodeApp::query()->with('class:id,name');

        if (!empty($request->input('name'))) {
            $query->where('name', 'like', '%' . $request->input('name') . '%');
        }
        if (!empty($request->input('alias'))) {
            $query->where('alias', 'like', '%' . $request->input('alias') . '%');
        }
        if ($request->filled('class_id')) {
            $query->where('class_id', (int) $request->input('class_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        // 按流程运行模式过滤：只返回支持该执行环境的节点应用
        $runMode = (int) $request->input('run_mode', 0);
        if ($runMode === \App\Apps\CmsproFlow\Models\Flow::RUN_MODE_ONLINE) {
            $query->whereJsonContains('handler', 'online');
        } elseif ($runMode === \App\Apps\CmsproFlow\Models\Flow::RUN_MODE_WIN) {
            $query->whereJsonContains('handler', 'windows');
        } elseif ($runMode === \App\Apps\CmsproFlow\Models\Flow::RUN_MODE_LINUX) {
            $query->whereJsonContains('handler', 'linux');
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
                'list' => $list,
                'total' => $total,
                'page' => $page,
                'page_size' => $pageSize,
            ],
        ]);
    }

    /**
     * 节点应用分类列表 API（树形排序：顶级在前，子级紧跟其后）
     */
    public function classes()
    {
        $all = NodeAppClass::orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'sort', 'status']);

        $ordered = [];
        foreach ($all->where('parent_id', 0) as $root) {
            $ordered[] = $root;
            foreach ($all->where('parent_id', $root->id) as $child) {
                $ordered[] = $child;
            }
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $ordered,
        ]);
    }

    /**
     * 保存节点应用分类
     */
    public function saveClass(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'parent_id' => 'required|integer|min:0',
            'name' => 'required|string|max:50',
            'sort' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'parent_id' => $data['parent_id'],
            'name' => $data['name'],
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? NodeAppClass::STATUS_ENABLED,
        ];

        if (!empty($data['id'])) {
            $class = NodeAppClass::findOrFail($data['id']);
            $class->update($payload);
        } else {
            $class = NodeAppClass::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $class,
        ]);
    }

    /**
     * 删除节点应用分类
     */
    public function deleteClass(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        if (NodeApp::where('class_id', $id)->exists()) {
            return response()->json(['code' => 1, 'message' => '该分类下有节点应用，请先迁移']);
        }

        NodeAppClass::where('id', $id)->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 保存节点应用
     */
    public function save(Request $request)
    {
        $id = $request->input('id');
        $uniqueRule = Rule::unique('app_cmspro_flow_node_apps', 'alias');
        if (!empty($id)) {
            $uniqueRule->ignore($id);
        }

        $data = $request->validate([
            'id' => 'nullable|integer',
            'class_id' => 'required|integer|min:1',
            'name' => 'required|string|max:50',
            'alias' => ['required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', $uniqueRule],
            'icon' => 'nullable|string|max:100',
            'config' => 'nullable|array',
            'port_type' => 'required|string|in:in,out,all',
            'handler' => 'nullable|array',
            'handler.*' => 'string|in:online,windows,linux',
            'local_handler' => 'nullable|string|max:100',
            'status' => 'nullable|integer|in:0,1',
            'sort' => 'nullable|integer|min:0',
        ]);

        $handlerList = $data['handler'] ?? [];
        if (!is_array($handlerList)) {
            $handlerList = [];
        }
        $handlerList = array_values(array_unique(array_filter($handlerList)));

        $payload = [
            'class_id' => $data['class_id'],
            'name' => $data['name'],
            'alias' => $data['alias'],
            'icon' => $data['icon'] ?? 'fa fa-cube',
            'config' => $data['config'] ?? ['inputs' => 1, 'outputs' => 1, 'fields' => []],
            'port_type' => $data['port_type'],
            'handler' => $handlerList,
            'local_handler' => trim($data['local_handler'] ?? ''),
            'status' => $data['status'] ?? NodeApp::STATUS_ENABLED,
            'sort' => $data['sort'] ?? 0,
        ];

        if (!empty($data['id'])) {
            $app = NodeApp::findOrFail($data['id']);
            $app->update($payload);
        } else {
            $app = NodeApp::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $app,
        ]);
    }

    /**
     * 删除节点应用
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        $app = NodeApp::find($id);
        if (!$app) {
            return response()->json(['code' => 1, 'message' => '节点应用不存在']);
        }

        // 系统内置节点不可删除（alias 不带 flow_ 前缀的内置节点）
        $builtinAliases = ['flow_start', 'flow_end', 'flow_relay'];
        if (in_array($app->alias, $builtinAliases, true)) {
            return response()->json(['code' => 1, 'message' => '系统内置节点不可删除']);
        }

        $app->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 切换节点应用状态
     */
    public function toggle(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $app = NodeApp::find($id);
        if (!$app) {
            return response()->json(['code' => 1, 'message' => '节点应用不存在']);
        }

        $app->status = $app->status === NodeApp::STATUS_ENABLED
            ? NodeApp::STATUS_DISABLED
            : NodeApp::STATUS_ENABLED;
        $app->save();

        return response()->json([
            'code' => 0,
            'message' => $app->status === NodeApp::STATUS_ENABLED ? '已启用' : '已禁用',
            'data' => $app,
        ]);
    }
}
