<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Apps\CmsproFlow\Models\FlowNode;
use App\Apps\CmsproFlow\Models\FlowCode;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端工作流：流程管理
 *
 * 用户可管理属于自己的流程与分类，并跳转到设计器和执行界面。
 * 分类与流程共用 flows 表，通过 type=TYPE_CATEGORY 区分，
 * 分类记录 user_id=当前用户 实现按用户隔离。
 */
class FlowController extends Controller
{
    /**
     * 我的流程列表页面
     */
    public function index()
    {
        return view('cmspro.flow::user.flow.index');
    }

    /**
     * Tab 容器页面
     */
    public function tabIndex()
    {
        return view('cmspro.flow::user.index');
    }

    /**
     * 流程表单页面（iframe 弹窗）
     */
    public function form(Request $request)
    {
        $id = (int) $request->input('id', 0);
        return view('cmspro.flow::user.flow.form', ['id' => $id]);
    }

    /**
     * 执行历史页面
     */
    public function history(Request $request)
    {
        $flowId = (int) $request->input('flow_id', 0);
        return view('cmspro.flow::user.flow.history', ['flowId' => $flowId]);
    }

    /**
     * 流程列表数据 API（仅返回当前用户的流程）
     */
    public function list(Request $request)
    {
        $userId = $request->user()->id;

        $query = Flow::query()
            ->from('app_cmspro_flow_flows as f')
            ->where('f.type', Flow::TYPE_FLOW)
            ->where('f.user_id', $userId)
            ->leftJoin('app_cmspro_flow_flows as c', 'f.parent_id', '=', 'c.id')
            ->select('f.*', 'c.name as category_name');

        if (!empty($request->input('name'))) {
            $query->where('f.name', 'like', '%' . $request->input('name') . '%');
        }
        if ($request->filled('status')) {
            $query->where('f.status', (int) $request->input('status'));
        }
        if ($request->filled('run_mode')) {
            $query->where('f.run_mode', (int) $request->input('run_mode'));
        }
        if ($request->filled('parent_id')) {
            $query->where('f.parent_id', (int) $request->input('parent_id'));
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
     * 保存流程（新建/编辑）
     */
    public function save(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'nullable|integer',
            'parent_id' => 'nullable|integer|min:0',
            'name' => 'required|string|max:100',
            'run_mode' => 'required|integer|in:0,1,2,3',
            'status' => 'nullable|integer|in:0,1',
            'debug' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'type' => Flow::TYPE_FLOW,
            'parent_id' => $data['parent_id'] ?? 0,
            'name' => $data['name'],
            'run_mode' => $data['run_mode'],
            'status' => $data['status'] ?? Flow::STATUS_ENABLED,
            'debug' => $data['debug'] ?? 0,
        ];

        if (!empty($data['id'])) {
            $flow = Flow::where('id', $data['id'])
                ->where('user_id', $userId)
                ->firstOrFail();

            // 禁止编辑后台创建的分类
            if ($flow->user_id == 0) {
                return response()->json(['code' => 1, 'message' => '系统分类不可编辑']);
            }

            $flow->update($payload);
        } else {
            $payload['user_id'] = $userId;
            $flow = Flow::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => $flow,
        ]);
    }

    /**
     * 删除流程（连同节点、代码一并清理）
     */
    public function delete(Request $request)
    {
        $userId = $request->user()->id;
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        $flow = Flow::where('id', $id)->where('user_id', $userId)->first();
        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在或无权操作']);
        }

        FlowNode::where('flow_id', $id)->delete();
        FlowCode::where('flow_id', $id)->delete();
        $flow->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 切换流程状态
     */
    public function toggle(Request $request)
    {
        $userId = $request->user()->id;
        $id = (int) $request->input('id', 0);

        $flow = Flow::where('id', $id)->where('user_id', $userId)->first();
        if (!$flow) {
            return response()->json(['code' => 1, 'message' => '流程不存在或无权操作']);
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
     * 执行历史列表 API
     */
    public function historyList(Request $request)
    {
        $userId = $request->user()->id;

        $query = FlowLog::query()->where('user_id', $userId);

        if ($request->filled('flow_id')) {
            $query->where('flow_id', (int) $request->input('flow_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', (int) $request->input('status'));
        }

        $page = (int) $request->input('page', 1);
        $pageSize = (int) $request->input('page_size', 20);

        $total = $query->count();
        $list = $query->with('flow:id,name')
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
     * 分类树数据 API
     *
     * GET /user/api/cmspro/flow/flow/categories
     */
    public function categories(Request $request)
    {
        $userId = $request->user()->id;
        $onlyUser = $request->boolean('only_user'); // true=仅用户自己的分类（用于下拉选择）

        $categories = Flow::where('type', Flow::TYPE_CATEGORY)
            ->where(function ($query) use ($userId, $onlyUser) {
                $query->where('user_id', $userId); // 用户自己创建的分类
                if (!$onlyUser) {
                    $query->orWhere('user_id', 0); // 后台创建的分类，所有人可见
                }
            })
            ->orderBy('sort')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'sort', 'status', 'user_id']);

        if ($onlyUser) {
            // 仅用户自己的分类，直接构建树返回（无"全部流程"虚拟节点）
            $tree = $this->buildTree($categories->toArray(), 0);
        } else {
            // 后台分类（user_id=0）排前面，用户自己的分类排后面
            $sorted = $categories->sortBy(function ($item) {
                return $item['user_id'] > 0 ? 1 : 0;
            })->values();

            // 统一构建完整分类树
            $allTree = $this->buildTree($sorted->toArray(), 0);

            // "全部流程"虚拟节点与一级分类同级展示
            $tree = array_merge(
                [
                    [
                        'id' => 0,
                        'parent_id' => -1,
                        'name' => '全部流程',
                        'children' => [],
                    ],
                ],
                $allTree
            );
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $tree,
        ]);
    }

    /**
     * 保存分类（新建/编辑）
     *
     * POST /user/api/cmspro/flow/flow/category/save
     */
    public function saveCategory(Request $request)
    {
        $userId = $request->user()->id;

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
            'user_id' => $userId,
            'run_mode' => Flow::RUN_MODE_NONE,
            'debug' => 0,
        ];

        if (!empty($data['id'])) {
            $flow = Flow::where('id', $data['id'])
                ->where('user_id', $userId)
                ->firstOrFail();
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
     *
     * POST /user/api/cmspro/flow/flow/category/delete
     */
    public function deleteCategory(Request $request)
    {
        $userId = $request->user()->id;
        $id = (int) $request->input('id', 0);
        if ($id <= 0) {
            return response()->json(['code' => 1, 'message' => '参数错误']);
        }

        $category = Flow::where('id', $id)->where('type', Flow::TYPE_CATEGORY)->first();
        if (!$category) {
            return response()->json(['code' => 1, 'message' => '分类不存在']);
        }

        // 禁止删除后台创建的分类
        if ($category->user_id == 0) {
            return response()->json(['code' => 1, 'message' => '系统分类不可删除']);
        }

        // 检查是否有子分类
        if (Flow::where('parent_id', $id)->where('user_id', $userId)->where('type', Flow::TYPE_CATEGORY)->exists()) {
            return response()->json(['code' => 1, 'message' => '请先删除子分类']);
        }
        // 检查分类下是否有流程
        if (Flow::where('parent_id', $id)->where('user_id', $userId)->where('type', Flow::TYPE_FLOW)->exists()) {
            return response()->json(['code' => 1, 'message' => '该分类下还有流程，请先迁移']);
        }

        Flow::where('id', $id)->where('user_id', $userId)->where('type', Flow::TYPE_CATEGORY)->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 递归构建分类树
     */
    protected function buildTree(array $items, int $parentId): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((int) $item['parent_id'] === $parentId) {
                $children = $this->buildTree($items, (int) $item['id']);
                $item['children'] = $children;
                $tree[] = $item;
            }
        }
        return $tree;
    }
}
