<?php

namespace App\Apps\CmsproFlow\Controllers\Admin;

use App\Apps\CmsproFlow\Models\Flow;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 工作流后台管理：流程与分类
 *
 * Flow 表通过 type 字段区分分类（TYPE_CATEGORY）与流程（TYPE_FLOW），
 * 通过 parent_id 维护分类树结构。
 */
class FlowController extends Controller
{
    /**
     * 流程列表页面
     */
    public function index()
    {
        return view('cmspro.flow::admin.flow.index');
    }

    /**
     * 流程表单页面
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::admin.flow.form', ['id' => $id]);
    }

    /**
     * 流程列表数据 API
     */
    public function list(Request $request)
    {
        $query = Flow::query()
            ->from('app_cmspro_flow_flows as f')
            ->where('f.type', Flow::TYPE_FLOW)
            ->leftJoin('app_cmspro_flow_flows as c', 'f.parent_id', '=', 'c.id')
            ->leftJoin('users as u', 'f.user_id', '=', 'u.id')
            ->select('f.*', 'c.name as category_name', 'u.username as user_name');

        if (!empty($request->input('user_name'))) {
            $query->where('u.username', 'like', '%' . $request->input('user_name') . '%');
        }
        if (!empty($request->input('name'))) {
            $query->where('f.name', 'like', '%' . $request->input('name') . '%');
        }
        if ($request->filled('status')) {
            $query->where('f.status', (int) $request->input('status'));
        }
        if ($request->filled('parent_id')) {
            $query->where('f.parent_id', (int) $request->input('parent_id'));
        }
        if ($request->filled('run_mode')) {
            $query->where('f.run_mode', (int) $request->input('run_mode'));
        }

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $total = $query->count();
        $list = $query->orderBy('f.id', 'desc')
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
     * 分类树数据 API
     */
    public function categories()
    {
        $categories = Flow::where('type', Flow::TYPE_CATEGORY)
            ->where('user_id', 0)
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'sort', 'status']);

        $tree = $this->buildTree($categories->toArray(), 0);

        // 附加 "全部流程" 虚拟根节点
        array_unshift($tree, ['id' => 0, 'parent_id' => -1, 'name' => '全部流程', 'children' => []]);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $tree,
        ]);
    }

    /**
     * 保存分类
     */
    public function saveCategory(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'parent_id' => 'required|integer|min:0',
            'name' => 'required|string|max:50',
            'sort' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'type' => Flow::TYPE_CATEGORY,
            'parent_id' => $data['parent_id'],
            'name' => $data['name'],
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? Flow::STATUS_ENABLED,
            'user_id' => 0,
            'run_mode' => Flow::RUN_MODE_NONE,
            'debug' => 0,
        ];

        if (!empty($data['id'])) {
            $flow = Flow::findOrFail($data['id']);
            $flow->update($payload);
        } else {
            $flow = Flow::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $flow,
        ]);
    }

    /**
     * 删除分类
     */
    public function deleteCategory(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        if (Flow::where('parent_id', $id)->exists()) {
            return response()->json(['code' => 1, 'message' => '请先删除子分类']);
        }
        if (Flow::where('parent_id', $id)->where('type', Flow::TYPE_FLOW)->exists()) {
            return response()->json(['code' => 1, 'message' => '该分类下还有流程，请先迁移']);
        }

        Flow::where('id', $id)->where('type', Flow::TYPE_CATEGORY)->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 保存流程
     */
    public function save(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'parent_id' => 'required|integer|min:0',
            'name' => 'required|string|max:100',
            'run_mode' => 'required|integer|in:0,1,2,3',
            'status' => 'nullable|integer|in:0,1',
            'debug' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'type' => Flow::TYPE_FLOW,
            'parent_id' => $data['parent_id'],
            'name' => $data['name'],
            'run_mode' => $data['run_mode'],
            'status' => $data['status'] ?? Flow::STATUS_ENABLED,
            'debug' => $data['debug'] ?? 0,
            'user_id' => $request->user()->id ?? 0,
        ];

        if (!empty($data['id'])) {
            $flow = Flow::findOrFail($data['id']);
            $flow->update($payload);
        } else {
            $flow = Flow::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $flow,
        ]);
    }

    /**
     * 删除流程（连同节点、连线、代码一并清理）
     */
    public function delete(Request $request)
    {
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        $flow = Flow::find($id);
        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在']);
        }

        // 关联清理通过模型的 boot 方法或此处显式执行
        \App\Apps\CmsproFlow\Models\FlowNode::where('flow_id', $id)->delete();
        \App\Apps\CmsproFlow\Models\FlowCode::where('flow_id', $id)->delete();
        $flow->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 切换流程状态
     */
    public function toggle(Request $request)
    {
        $id = (int) $request->input('id', 0);
        $flow = Flow::find($id);
        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在']);
        }

        $flow->status = $flow->status === Flow::STATUS_ENABLED
            ? Flow::STATUS_DISABLED
            : Flow::STATUS_ENABLED;
        $flow->save();

        return response()->json([
            'code' => 0,
            'message' => $flow->status === Flow::STATUS_ENABLED ? '已启用' : '已禁用',
            'data' => $flow,
        ]);
    }

    /**
     * 递归构建分类树
     */
    protected function buildTree(array $items, int $parentId): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((int) $item['parent_id'] === $parentId) {
                $item['children'] = $this->buildTree($items, (int) $item['id']);
                $tree[] = $item;
            }
        }
        return $tree;
    }
}
