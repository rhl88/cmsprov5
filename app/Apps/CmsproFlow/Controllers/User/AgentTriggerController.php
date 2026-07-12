<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\AgentTrigger;
use App\Apps\CmsproFlow\Models\AgentDef;
use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Services\AgentTriggerService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端：Agent 触发器管理（Agent Runtime · P1-7 真实调度）
 *
 * 提供三种触发方式（cron/webhook/event）触发器的增删改查与手动测试。
 */
class AgentTriggerController extends Controller
{
    public function __construct(
        protected AgentTriggerService $service
    ) {}

    /**
     * 触发器列表（当前用户）
     */
    public function list(Request $request)
    {
        $userId = $request->user()->id;

        $list = AgentTrigger::where('user_id', $userId)
            ->orderByDesc('id')
            ->get()
            ->map(function (AgentTrigger $t) {
                return [
                    'id' => $t->id,
                    'name' => $t->name,
                    'flow_id' => $t->flow_id,
                    'agent_def_id' => $t->agent_def_id,
                    'type' => $t->type,
                    'type_name' => $t->type_name,
                    'status' => $t->status,
                    'cron_expression' => $t->cron_expression,
                    'webhook_token' => $t->webhook_token,
                    'webhook_url' => $t->webhook_token ? url("/webhook/cmspro/flow/agent/{$t->webhook_token}") : '',
                    'event_name' => $t->event_name,
                    'goal' => $t->goal,
                    'last_triggered_at' => $t->last_triggered_at,
                    'trigger_count' => $t->trigger_count,
                    'create_time' => $t->create_time,
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['list' => $list],
        ]);
    }

    /**
     * 新建/更新触发器
     */
    public function save(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:100',
            'flow_id' => 'nullable|integer',
            'agent_def_id' => 'nullable|integer',
            'type' => 'required|integer|in:1,2,3',
            'status' => 'nullable|integer|in:0,1',
            'cron_expression' => 'nullable|string|max:50',
            'event_name' => 'nullable|string|max:150',
            'goal' => 'required|string|max:5000',
            'system_prompt' => 'nullable|string|max:5000',
            'model' => 'nullable|string|max:100',
            'tools' => 'nullable|array',
            'tools.*' => 'string|max:100',
            'max_steps' => 'nullable|integer|min:1|max:50',
        ]);

        $type = (int) $data['type'];

        // 类型必填项校验
        if ($type === AgentTrigger::TYPE_CRON && empty($data['cron_expression'])) {
            return response()->json(['code' => 1, 'message' => '定时触发必须填写 Cron 表达式']);
        }
        if ($type === AgentTrigger::TYPE_EVENT && empty($data['event_name'])) {
            return response()->json(['code' => 1, 'message' => '事件触发必须填写事件名']);
        }

        // 关联工作流归属校验
        $flowId = (int) ($data['flow_id'] ?? 0);
        if ($flowId > 0) {
            Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();
        }

        // 引用 Agent 实体归属校验
        $agentDefId = (int) ($data['agent_def_id'] ?? 0);
        if ($agentDefId > 0) {
            AgentDef::where('id', $agentDefId)->where('user_id', $userId)->firstOrFail();
        }

        $payload = [
            'user_id' => $userId,
            'flow_id' => $flowId,
            'agent_def_id' => $agentDefId,
            'name' => $data['name'],
            'type' => $type,
            'status' => $data['status'] ?? AgentTrigger::STATUS_ENABLED,
            'cron_expression' => $data['cron_expression'] ?? null,
            'event_name' => $data['event_name'] ?? null,
            'goal' => $data['goal'],
            'system_prompt' => $data['system_prompt'] ?? null,
            'model' => $data['model'] ?? null,
            'tools' => $data['tools'] ?? [],
            'max_steps' => $data['max_steps'] ?? null,
        ];

        $id = (int) ($data['id'] ?? 0);
        if ($id > 0) {
            $trigger = AgentTrigger::where('id', $id)->where('user_id', $userId)->firstOrFail();
            $trigger = $this->service->update($trigger, $payload);
        } else {
            $trigger = $this->service->create($payload);
        }

        return response()->json([
            'code' => 0,
            'message' => '保存成功',
            'data' => [
                'id' => $trigger->id,
                'webhook_url' => $trigger->webhook_token ? url("/webhook/cmspro/flow/agent/{$trigger->webhook_token}") : '',
            ],
        ]);
    }

    /**
     * 删除触发器
     */
    public function delete(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
        ]);

        $trigger = AgentTrigger::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();
        $this->service->delete($trigger);

        return response()->json(['code' => 0, 'message' => '删除成功']);
    }

    /**
     * 启停触发器
     */
    public function toggle(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
            'status' => 'required|integer|in:0,1',
        ]);

        $trigger = AgentTrigger::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();
        $this->service->update($trigger, ['status' => (int) $data['status']]);

        return response()->json(['code' => 0, 'message' => '操作成功']);
    }

    /**
     * 手动触发一次（验证配置）
     */
    public function test(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'id' => 'required|integer',
        ]);

        $trigger = AgentTrigger::where('id', $data['id'])->where('user_id', $userId)->firstOrFail();

        try {
            $run = $this->service->fire($trigger);
        } catch (\Throwable $e) {
            return response()->json(['code' => 1, 'message' => '触发失败：' . $e->getMessage()]);
        }

        return response()->json([
            'code' => 0,
            'message' => '已触发',
            'data' => [
                'run_id' => $run->id,
                'status' => $run->status,
                'status_name' => $run->status_name,
                'final_output' => $run->final_output,
            ],
        ]);
    }
}
