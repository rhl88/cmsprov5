<?php

namespace App\Apps\CmsproUsercenter\Controllers\Slave;

use App\Apps\CmsproUsercenter\Models\SyncLog;
use App\Apps\CmsproUsercenter\Services\SyncService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SyncReceiverController extends Controller
{
    protected SyncService $syncService;

    public function __construct(SyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * 接收主站Webhook推送
     */
    public function receive(Request $request)
    {
        // 验证签名
        if (!$this->syncService->verifyIncomingSignature($request->all())) {
            return response()->json(['error' => 'signature_invalid', 'message' => '签名验证失败'], 401);
        }

        $data = $request->all();

        // 记录同步日志
        $syncLog = SyncLog::create([
            'direction' => 'pull',
            'target_url' => $request->url(),
            'data_type' => $data['data_type'] ?? '',
            'data_id' => $data['data_id'] ?? '',
            'payload' => $data['payload'] ?? [],
            'status' => SyncLog::STATUS_PENDING,
        ]);

        // 处理同步数据
        $result = $this->syncService->handleIncomingSync($data);

        if ($result['success']) {
            $syncLog->markSuccess();
            return response()->json(['success' => true]);
        } else {
            $syncLog->markFailed($result['message']);
            return response()->json(['success' => false, 'message' => $result['message']], 500);
        }
    }
}
