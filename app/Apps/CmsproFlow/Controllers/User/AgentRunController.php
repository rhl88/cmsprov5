<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\AgentRun;
use App\Apps\CmsproFlow\Models\AgentApproval;
use App\Apps\CmsproFlow\Models\AgentDef;
use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Jobs\RunAgentJob;
use App\Apps\CmsproFlow\Services\AgentLoopEngine;
use App\Apps\CmsproFlow\Services\MemoryService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 用户端工作流：Agent 自主运行（Agent Runtime · P0-1 / P0-3 会话记忆）
 *
 * 启动 AgentLoopEngine 的 ReAct 循环运行，并提供运行详情、历史查询与会话记忆管理。
 */
class AgentRunController extends Controller
{
    public function __construct(
        protected AgentLoopEngine $engine,
        protected MemoryService $memory
    ) {}

    /**
     * Agent 运行页面（可选携带 flow_id 预填）
     */
    public function runView(Request $request)
    {
        $userId = $request->user()->id;
        $flowId = (int) $request->query('flow_id', 0);

        $flow = null;
        if ($flowId > 0) {
            $flow = Flow::where('id', $flowId)->where('user_id', $userId)->first();
        }

        return view('cmspro.flow::user.agent.run', [
            'flow' => $flow,
            'flowId' => $flow ? $flow->id : 0,
        ]);
    }

    /**
     * 启动一次 Agent 运行
     */
    public function start(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'nullable|integer',
            'agent_def_id' => 'nullable|integer',
            'session_id' => 'nullable|string|max:64',
            'goal' => 'required|string|max:5000',
            'system_prompt' => 'nullable|string|max:5000',
            'model' => 'nullable|string|max:100',
            'tools' => 'nullable|array',
            'tools.*' => 'string|max:100',
            'approval_tools' => 'nullable|array',
            'approval_tools.*' => 'string|max:100',
            'max_steps' => 'nullable|integer|min:1|max:50',
            'async' => 'nullable|boolean',
        ]);

        $flowId = (int) ($data['flow_id'] ?? 0);
        // 若指定工作流，校验归属
        if ($flowId > 0) {
            Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();
        }

        // 若引用可复用 Agent 实体，校验归属与启用状态
        $agentDefId = (int) ($data['agent_def_id'] ?? 0);
        if ($agentDefId > 0) {
            $agentDef = AgentDef::where('id', $agentDefId)->where('user_id', $userId)->firstOrFail();
            if (!$agentDef->isEnabled()) {
                return response()->json(['code' => 1, 'message' => '所选 Agent 已停用，无法运行']);
            }
        }

        // 会话标识：空则新建一个会话（用于会话短期记忆延续）
        $sessionId = trim((string) ($data['session_id'] ?? ''));
        if ($sessionId === '') {
            $sessionId = MemoryService::newSessionId();
        }

        $options = [
            'flow_id' => $flowId,
            'agent_def_id' => $agentDefId,
            'user_id' => $userId,
            'session_id' => $sessionId,
            'goal' => $data['goal'],
            'system_prompt' => $data['system_prompt'] ?? null,
            'model' => $data['model'] ?? null,
            'tools' => $data['tools'] ?? [],
            'max_steps' => $data['max_steps'] ?? null,
        ];
        // 仅在显式传入时覆盖审批名单，否则由 AgentDef 默认填充
        if (array_key_exists('approval_tools', $data)) {
            $options['approval_tools'] = $data['approval_tools'] ?? [];
        }

        // 异步：先落 PENDING 记录，再入队由 worker 执行，立即返回排队态
        if (!empty($data['async'])) {
            $run = $this->engine->createPendingRun($options);
            RunAgentJob::dispatch($run->id, 'start');

            return response()->json([
                'code' => 0,
                'message' => '已进入执行队列',
                'data' => [
                    'run_id' => $run->id,
                    'session_id' => $sessionId,
                    'status' => $run->status,
                    'status_name' => $run->status_name,
                    'async' => true,
                ],
            ]);
        }

        $run = $this->engine->run($options);

        return response()->json([
            'code' => 0,
            'message' => $run->status === AgentRun::STATUS_SUCCESS ? '运行成功' : '运行结束',
            'data' => [
                'run_id' => $run->id,
                'session_id' => $sessionId,
                'status' => $run->status,
                'status_name' => $run->status_name,
                'steps_count' => $run->steps_count,
                'final_output' => $run->final_output,
                'error' => $run->error,
                'total_tokens' => $run->total_tokens,
                'duration' => $run->duration,
                'async' => false,
            ],
        ]);
    }

    /**
     * 恢复一次被中断/暂停的 Agent 运行
     */
    public function resume(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'run_id' => 'required|integer',
            'max_steps' => 'nullable|integer|min:1|max:50',
            'async' => 'nullable|boolean',
        ]);

        $run = AgentRun::where('id', $data['run_id'])
            ->where('user_id', $userId)
            ->firstOrFail();

        // 异步续跑：入队执行，立即返回排队态（复用当前状态，worker 内 resume 会置 RUNNING）
        if (!empty($data['async'])) {
            if ((int) ($data['max_steps'] ?? 0) > 0) {
                $run->max_steps = max(1, min((int) $data['max_steps'], 50));
                $run->save();
            }
            RunAgentJob::dispatch($run->id, 'resume');

            return response()->json([
                'code' => 0,
                'message' => '已进入执行队列',
                'data' => [
                    'run_id' => $run->id,
                    'session_id' => $run->session_id,
                    'status' => $run->status,
                    'status_name' => $run->status_name,
                    'async' => true,
                ],
            ]);
        }

        $run = $this->engine->resume($run, [
            'max_steps' => $data['max_steps'] ?? null,
        ]);

        return response()->json([
            'code' => 0,
            'message' => $run->status === AgentRun::STATUS_SUCCESS ? '运行成功' : '运行结束',
            'data' => [
                'run_id' => $run->id,
                'session_id' => $run->session_id,
                'status' => $run->status,
                'status_name' => $run->status_name,
                'steps_count' => $run->steps_count,
                'final_output' => $run->final_output,
                'error' => $run->error,
                'total_tokens' => $run->total_tokens,
                'duration' => $run->duration,
                'async' => false,
            ],
        ]);
    }

    /**
     * 查询运行详情 + 步骤列表
     */
    public function detail(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'run_id' => 'required|integer',
        ]);

        $run = AgentRun::where('id', $data['run_id'])
            ->where('user_id', $userId)
            ->firstOrFail();

        $steps = $run->steps()->get()->map(function ($step) {
            return [
                'step_no' => $step->step_no,
                'type' => $step->type,
                'thought' => $step->thought,
                'tool_name' => $step->tool_name,
                'tool_arguments' => $step->tool_arguments,
                'tool_success' => $step->tool_success,
                'observation' => $step->observation,
                'latency_ms' => $step->latency_ms,
                'prompt_tokens' => $step->prompt_tokens,
                'completion_tokens' => $step->completion_tokens,
                'total_tokens' => $step->total_tokens,
                'error' => $step->error,
                'create_time' => $step->create_time,
            ];
        });

        // 待审批记录（P2-11 人在环路）：仅在运行处于待审批态时返回
        $pendingApproval = null;
        if ($run->isWaitingApproval()) {
            $approval = AgentApproval::where('run_id', $run->id)
                ->where('status', AgentApproval::STATUS_PENDING)
                ->orderByDesc('id')
                ->first();
            if ($approval !== null) {
                $pendingApproval = [
                    'id' => $approval->id,
                    'run_id' => $run->id,
                    'step_no' => $approval->step_no,
                    'summary' => $approval->summary,
                    'tool_calls' => $approval->tool_calls,
                    'create_time' => $approval->create_time,
                ];
            }
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'run' => [
                    'id' => $run->id,
                    'flow_id' => $run->flow_id,
                    'goal' => $run->goal,
                    'model' => $run->model,
                    'tools' => $run->tools,
                    'status' => $run->status,
                    'status_name' => $run->status_name,
                    'stop_reason' => $run->stop_reason,
                    'stop_reason_name' => $run->stop_reason_name,
                    'final_output' => $run->final_output,
                    'error' => $run->error,
                    'steps_count' => $run->steps_count,
                    'max_steps' => $run->max_steps,
                    'prompt_tokens' => $run->prompt_tokens,
                    'completion_tokens' => $run->completion_tokens,
                    'total_tokens' => $run->total_tokens,
                    'duration' => $run->duration,
                    'start_at' => $run->start_at,
                    'end_at' => $run->end_at,
                ],
                'steps' => $steps,
                'pending_approval' => $pendingApproval,
            ],
        ]);
    }

    /**
     * 审批待人工确认的工具调用（P2-11 人在环路）
     *
     * approved=true 批准执行并恢复运行；approved=false 拒绝执行并让 Agent 换方案。
     */
    public function approve(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'run_id' => 'required|integer',
            'approved' => 'required|boolean',
            'comment' => 'nullable|string|max:500',
            'async' => 'nullable|boolean',
        ]);

        $run = AgentRun::where('id', $data['run_id'])
            ->where('user_id', $userId)
            ->firstOrFail();

        if (!$run->isWaitingApproval()) {
            return response()->json(['code' => 1, 'message' => '该运行当前不处于待审批状态']);
        }

        $approval = AgentApproval::where('run_id', $run->id)
            ->where('status', AgentApproval::STATUS_PENDING)
            ->orderByDesc('id')
            ->first();
        if ($approval === null) {
            return response()->json(['code' => 1, 'message' => '未找到待审批记录']);
        }

        $approved = (bool) $data['approved'];
        $comment = $data['comment'] ?? null;

        // 落定审批记录
        $approval->status = $approved ? AgentApproval::STATUS_APPROVED : AgentApproval::STATUS_REJECTED;
        $approval->decided_by = (string) $userId;
        $approval->comment = $comment;
        $approval->decided_at = now();
        $approval->save();

        // 异步：入队恢复执行，立即返回排队态
        if (!empty($data['async'])) {
            RunAgentJob::dispatch($run->id, $approved ? 'approve' : 'reject');

            return response()->json([
                'code' => 0,
                'message' => '已提交，恢复执行中',
                'data' => [
                    'run_id' => $run->id,
                    'status' => AgentRun::STATUS_RUNNING,
                    'async' => true,
                ],
            ]);
        }

        $run = $this->engine->resumeFromApproval($run, $approved, $comment);

        return response()->json([
            'code' => 0,
            'message' => $approved ? '已批准并恢复运行' : '已拒绝，Agent 将调整方案',
            'data' => [
                'run_id' => $run->id,
                'status' => $run->status,
                'status_name' => $run->status_name,
                'steps_count' => $run->steps_count,
                'final_output' => $run->final_output,
                'error' => $run->error,
                'total_tokens' => $run->total_tokens,
                'duration' => $run->duration,
                'async' => false,
            ],
        ]);
    }

    /**
     * 查询某工作流的运行历史（分页）
     */
    public function list(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'flow_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $page = (int) ($data['page'] ?? 1);
        $limit = (int) ($data['limit'] ?? 20);

        $query = AgentRun::where('user_id', $userId);
        if (!empty($data['flow_id'])) {
            $query->where('flow_id', (int) $data['flow_id']);
        }

        $total = $query->count();
        $runs = $query->orderByDesc('id')
            ->forPage($page, $limit)
            ->get()
            ->map(function ($run) {
                return [
                    'id' => $run->id,
                    'flow_id' => $run->flow_id,
                    'goal' => $run->goal,
                    'status' => $run->status,
                    'status_name' => $run->status_name,
                    'steps_count' => $run->steps_count,
                    'total_tokens' => $run->total_tokens,
                    'duration' => $run->duration,
                    'create_time' => $run->create_time,
                ];
            });

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'total' => $total,
                'list' => $runs,
            ],
        ]);
    }

    /**
     * 查询某会话的记忆历史（供前端展示会话上下文）
     */
    public function memories(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'session_id' => 'required|string|max:64',
        ]);

        $list = $this->memory->history($data['session_id'], $userId);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'session_id' => $data['session_id'],
                'list' => $list,
            ],
        ]);
    }

    /**
     * 清空某会话的记忆
     */
    public function clearMemory(Request $request)
    {
        $userId = $request->user()->id;

        $data = $request->validate([
            'session_id' => 'required|string|max:64',
        ]);

        $deleted = $this->memory->clearSession($data['session_id'], $userId);

        return response()->json([
            'code' => 0,
            'message' => '会话记忆已清空',
            'data' => [
                'deleted' => $deleted,
            ],
        ]);
    }
}
