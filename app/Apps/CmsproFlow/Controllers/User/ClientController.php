<?php

namespace App\Apps\CmsproFlow\Controllers\User;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Apps\CmsproFlow\Services\FlowSnapshotService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * 桌面端独立客户端 API
 *
 * - pull：客户端拉取指定流程的 DAG 快照（下发，覆盖客户端本地缓存）
 * - report：客户端执行后回传运行结果，落 FlowLog
 * 仅对运行模式为桌面端（Win/Linux）的流程开放。
 */
class ClientController extends Controller
{
    public function __construct(protected FlowSnapshotService $snapshot)
    {
    }

    /**
     * 下发流程快照
     *
     * GET /user/api/cmspro/flow/client/pull/{flowId}
     */
    public function pull(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        if ($flow->status !== Flow::STATUS_ENABLED) {
            return response()->json(['code' => 1, 'message' => '流程未启用']);
        }
        if (!in_array($flow->run_mode, [Flow::RUN_MODE_WIN, Flow::RUN_MODE_LINUX], true)) {
            return response()->json(['code' => 1, 'message' => '该流程非桌面端运行模式']);
        }

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => $this->snapshot->build($flowId),
        ]);
    }

    /**
     * 回传执行结果
     *
     * POST /user/api/cmspro/flow/client/report/{flowId}
     * Body: { status:int, output:string, error:string, duration:int }
     */
    public function report(Request $request, int $flowId)
    {
        $userId = $request->user()->id;
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->firstOrFail();

        $data = $request->validate([
            'status' => 'required|integer',
            'output' => 'nullable|string',
            'error' => 'nullable|string',
            'duration' => 'nullable|integer',
        ]);

        $log = FlowLog::create([
            'flow_id' => $flowId,
            'user_id' => $userId,
            'run_mode' => $flow->run_mode,
            'status' => (int) $data['status'],
            'output' => mb_substr((string) ($data['output'] ?? ''), 0, 60000),
            'error' => mb_substr((string) ($data['error'] ?? ''), 0, 60000),
            'start_at' => now(),
            'end_at' => now(),
            'duration' => (int) ($data['duration'] ?? 0),
        ]);

        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => ['log_id' => $log->id],
        ]);
    }
}
