<?php

namespace App\Apps\Unilogin\Controllers;

use App\Apps\Unilogin\Models\NotificationConfig;
use App\Apps\Unilogin\Models\NotificationLog;
use App\Apps\Unilogin\Services\NotificationService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class NotificationConfigController
{
    protected NotificationService $notificationService;

    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }

    public function show()
    {
        $configs = NotificationConfig::all()->keyBy('type');

        return response()->json(ApiResponse::success($configs));
    }

    public function update(Request $request, string $type)
    {
        $request->validate([
            'config' => 'required|array',
        ]);

        try {
            $config = NotificationConfig::updateOrCreate(
                ['type' => $type],
                ['config' => $request->input('config')]
            );

            return response()->json(ApiResponse::success($config, '更新成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function test(Request $request, string $type)
    {
        $request->validate([
            'recipient' => 'required|string',
        ]);

        $recipient = $request->input('recipient');

        try {
            $result = $type === 'email'
                ? $this->notificationService->testEmail($recipient)
                : $this->notificationService->testSms($recipient);

            if ($result) {
                return response()->json(ApiResponse::success(null, '测试发送成功'));
            }

            return response()->json(ApiResponse::error(40001, '测试发送失败'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    public function logs(Request $request)
    {
        $query = NotificationLog::orderBy('create_time', 'desc');

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('recipient')) {
            $query->where('recipient', 'like', "%{$request->input('recipient')}%");
        }

        $perPage = min($request->input('per_page', 15), 50);
        $paginator = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($paginator));
    }
}
