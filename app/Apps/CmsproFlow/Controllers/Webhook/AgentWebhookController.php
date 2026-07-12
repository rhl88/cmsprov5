<?php

namespace App\Apps\CmsproFlow\Controllers\Webhook;

use App\Apps\CmsproFlow\Models\AgentTrigger;
use App\Apps\CmsproFlow\Services\AgentTriggerService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Agent Webhook 触发入口（Agent Runtime · P1-7 真实调度）
 *
 * 免登录、无状态入口：外部系统 POST 带 token 的 URL 即触发一次 Agent 运行。
 */
class AgentWebhookController extends Controller
{
    public function __construct(
        protected AgentTriggerService $service
    ) {}

    /**
     * POST /webhook/cmspro/flow/agent/{token}
     */
    public function trigger(Request $request, string $token)
    {
        $trigger = AgentTrigger::where('type', AgentTrigger::TYPE_WEBHOOK)
            ->where('webhook_token', $token)
            ->where('status', AgentTrigger::STATUS_ENABLED)
            ->first();

        if ($trigger === null) {
            return response()->json([
                'code' => 1,
                'message' => 'Webhook 无效或触发器已停用',
            ], 404);
        }

        // 请求体作为 payload，供 goal 占位符渲染
        $payload = $request->all();

        try {
            $run = $this->service->fire($trigger, $payload);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'message' => '触发执行失败：' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'code' => 0,
            'message' => 'triggered',
            'data' => [
                'run_id' => $run->id,
                'status' => $run->status,
                'status_name' => $run->status_name,
                'steps_count' => $run->steps_count,
                'final_output' => $run->final_output,
            ],
        ]);
    }
}
