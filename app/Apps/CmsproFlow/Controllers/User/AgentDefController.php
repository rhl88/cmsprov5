<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\AgentDef;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端：可复用 Agent 实体管理（Agent Runtime · P2-9）
 *
 * 提供用户私有 Agent 定义（persona + 工具白名单 + 模型 + 步数上限）的增删改查，
 * 供运行页 / 触发器通过 agent_def_id 引用复用。
 */
class AgentDefController extends Controller
{
    /**
     * Agent 管理页面
     */
    public function defView()
    {
        return view('cmspro.flow::user.agent.def');
    }

    /**
     * Agent 列表（当前用户，分页）
     */
    public function list(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $page = (int) ($data['page'] ?? 1);
        $limit = (int) ($data['limit'] ?? 20);

        $query = AgentDef::where('user_id', $userId);
        $total = $query->count();
        $list = $query->orderByDesc('id')
            ->forPage($page, $limit)
            ->get()
            ->map(function (AgentDef $a) {
                return [
                    'id' => $a->id,
                    'name' => $a->name,
                    'description' => $a->description,
                    'model' => $a->model,
                    'tools' => $a->tools ?? [],
                    'max_steps' => $a->max_steps,
                    'status' => $a->status,
                    'run_count' => $a->run_count,
                    'last_run_at' => $a->last_run_at,
                    'create_time' => $a->create_time,
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['total' => $total, 'list' => $list],
        ]);
    }

    /**
     * Agent 详情
     */
    public function detail(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
        ]);

        $agent = AgentDef::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'id' => $agent->id,
                'name' => $agent->name,
                'description' => $agent->description,
                'persona' => $agent->persona,
                'model' => $agent->model,
                'tools' => $agent->tools ?? [],
                'approval_tools' => $agent->approval_tools ?? [],
                'max_steps' => $agent->max_steps,
                'status' => $agent->status,
            ],
        ]);
    }

    /**
     * 新建/更新 Agent（id 有则更新，校验归属）
     */
    public function save(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'persona' => 'nullable|string|max:5000',
            'model' => 'nullable|string|max:100',
            'tools' => 'nullable|array',
            'tools.*' => 'string|max:100',
            'approval_tools' => 'nullable|array',
            'approval_tools.*' => 'string|max:100',
            'max_steps' => 'nullable|integer|min:1|max:50',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $payload = [
            'user_id' => $userId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'persona' => $data['persona'] ?? null,
            'model' => $data['model'] ?? null,
            'tools' => $data['tools'] ?? [],
            'approval_tools' => $data['approval_tools'] ?? [],
            'max_steps' => $data['max_steps'] ?? null,
            'status' => $data['status'] ?? AgentDef::STATUS_ENABLED,
        ];

        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) {
            $agent = AgentDef::where('id', $id)->where('user_id', $userId)->firstOrFail();
            $agent->update($payload);
        } else {
            $agent = AgentDef::create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => ['id' => $agent->id],
        ]);
    }

    /**
     * 删除 Agent（校验归属）
     */
    public function delete(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
        ]);

        $agent = AgentDef::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();
        $agent->delete();

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 启停 Agent
     */
    public function toggle(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $agent = AgentDef::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();
        $agent->update(['status' => (int) $data['status']]);

        return response()->json(['code' => 0, 'message' => '操作成功']);
    }

    /**
     * 精简列表（供运行页 / 触发器下拉选择，仅返回启用项）
     */
    public function options(Request $request)
    {
        $userId = $request->user()->id;

        $list = AgentDef::where('user_id', $userId)
            ->where('status', AgentDef::STATUS_ENABLED)
            ->orderByDesc('id')
            ->get(['id', 'name'])
            ->map(function (AgentDef $a) {
                return ['id' => $a->id, 'name' => $a->name];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['list' => $list],
        ]);
    }
}
