<?php

namespace App\Apps\CmsproUsercenter\Controllers\Admin;

use App\Apps\CmsproUsercenter\Models\SyncLog;
use App\Apps\CmsproUsercenter\Services\SyncService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class SyncLogController extends Controller
{
    /**
     * 同步日志页面
     */
    public function index()
    {
        return view('cmspro.usercenter::Admin.sync-logs');
    }

    /**
     * 同步日志列表
     */
    public function list(Request $request)
    {
        $query = SyncLog::query();

        if ($request->filled('direction')) {
            $query->where('direction', $request->input('direction'));
        }
        if ($request->filled('data_type')) {
            $query->where('data_type', $request->input('data_type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $list = $query->orderBy('id', 'desc')
            ->paginate($request->input('limit', 15));

        return response()->json([
            'code' => 0,
            'count' => $list->total(),
            'data' => $list->items(),
        ]);
    }

    /**
     * 重试单条同步
     */
    public function retry($id)
    {
        $log = SyncLog::findOrFail($id);

        if ($log->status !== SyncLog::STATUS_FAILED) {
            return response()->json(['code' => 1, 'message' => '只能重试失败的记录']);
        }

        if ($log->direction === 'push') {
            $payload = is_array($log->payload) ? $log->payload : json_decode($log->payload, true);
            try {
                $response = Http::timeout(10)
                    ->post($log->target_url, $payload);

                if ($response->successful()) {
                    $log->markSuccess();
                    return response()->json(['code' => 0, 'message' => '重试成功']);
                }
                $log->markFailed('HTTP ' . $response->status());
                return response()->json(['code' => 1, 'message' => '重试失败：HTTP ' . $response->status()]);
            } catch (\Throwable $e) {
                $log->markFailed($e->getMessage());
                return response()->json(['code' => 1, 'message' => '重试失败：' . $e->getMessage()]);
            }
        }

        return response()->json(['code' => 1, 'message' => '拉取类型暂不支持手动重试']);
    }

    /**
     * 重试所有失败记录
     */
    public function retryAllFailed()
    {
        $syncService = app(SyncService::class);
        $count = $syncService->retryFailedPushes();

        return response()->json(['code' => 0, 'message' => "已重试 {$count} 条记录"]);
    }
}
