<?php

namespace App\Apps\Payclient\Controllers\Admin;

use App\Apps\Payclient\Services\ApplicationService;
use App\Apps\Payclient\Services\ConfigService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ApplicationController extends Controller
{
    public function __construct(
        private ApplicationService $applicationService,
        private ConfigService $configService,
    ) {}

    public function index()
    {
        return view('payclient::Admin.apply');
    }

    public function submit(Request $request)
    {
        $request->validate([
            'app_name' => 'required|string|max:100',
            'app_description' => 'required|string|max:1000',
            'contact_name' => 'required|string|max:50',
            'contact_email' => 'required|email|max:100',
            'contact_phone' => 'required|string|max:20',
            'notify_url' => 'nullable|url',
            'callback_url' => 'nullable|url',
        ]);

        try {
            $result = $this->applicationService->submitApplication($request->all());

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '提交失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '申请已提交',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function refreshStatus()
    {
        try {
            $result = $this->applicationService->refreshStatus();

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '刷新失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '状态已更新',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function syncConfig()
    {
        try {
            $result = $this->applicationService->syncConfig();

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '同步失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => '配置已同步',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function restore(Request $request)
    {
        $request->validate([
            'apply_key' => 'required|string|max:64',
            'apply_secret' => 'required|string|max:128',
            'sync' => 'nullable|boolean',
        ]);

        try {
            $result = $this->applicationService->restoreCredentials([
                'apply_key' => $request->input('apply_key'),
                'apply_secret' => $request->input('apply_secret'),
                'sync' => $request->input('sync', true),
            ]);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '恢复失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => $result['message'],
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function getEnabledChannels()
    {
        try {
            $result = $this->applicationService->getEnabledChannels();

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'] ?? '获取失败'], 400);
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function getChannelsConfig()
    {
        try {
            $channels = $this->applicationService->getChannelsWithStatus();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $channels,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function saveChannels(Request $request)
    {
        $request->validate([
            'channel_ids' => 'required|array',
            'channel_ids.*' => 'integer',
        ]);

        try {
            $result = $this->applicationService->saveChannels($request->input('channel_ids'));

            return response()->json([
                'code' => 0,
                'message' => '渠道配置已保存',
                'data' => $result,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function getConfig()
    {
        try {
            $credentials = $this->configService->getCredentials();

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'app_id' => $credentials['app_id'],
                    'app_secret' => $credentials['app_secret'],
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function testConnection()
    {
        try {
            $serverUrl = $this->configService->getServerUrl();

            Http::timeout(10)->get($serverUrl . '/api/payment/v1/project/status', [
                'apply_key' => 'test',
            ]);

            return response()->json(['code' => 0, 'message' => '连接成功']);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => '连接失败: ' . $e->getMessage()], 400);
        }
    }

    public function getStatus()
    {
        try {
            $application = $this->applicationService->getCurrentApplication();

            if ($application) {
                try {
                    $this->applicationService->refreshStatus();
                    $application = $application->fresh();
                } catch (\Throwable $e) {
                }
            }

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => $application,
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function getRefundSettings()
    {
        try {
            $enabled = $this->configService->get('refund_enabled');
            $reviewRequired = $this->configService->get('refund_review_required');

            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'refund_enabled' => $enabled === '1' || $enabled === 1,
                    'refund_review_required' => $reviewRequired === '1' || $reviewRequired === 1,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }

    public function saveRefundSettings(Request $request)
    {
        try {
            $data = $request->validate([
                'refund_enabled' => 'required|in:0,1',
                'refund_review_required' => 'required|in:0,1',
            ]);

            $this->configService->set('refund_enabled', (string) $data['refund_enabled']);
            $this->configService->set('refund_review_required', (string) $data['refund_review_required']);

            return response()->json(['code' => 0, 'message' => '退款设置已保存']);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage()], 400);
        }
    }
}
