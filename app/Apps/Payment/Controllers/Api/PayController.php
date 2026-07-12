<?php

namespace App\Apps\Payment\Controllers\Api;

use App\Apps\Payment\Services\PayService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PayController extends Controller
{
    public function create(Request $request)
    {
        $input = $request->all();
        Log::info('Payment API: create 订单创建请求', [
            'input' => $input,
            'ip' => $request->ip(),
        ]);

        $request->validate([
            'out_trade_no' => 'required|string|max:64',
            'amount' => 'required|numeric|min:0.01',
            'pay_method' => 'required|string|max:50',
            'subject' => 'nullable|string|max:200',
            'body' => 'nullable|string',
            'notify_url' => 'nullable|string|max:500',
            'callback_url' => 'nullable|string|max:500',
            'client_ip' => 'nullable|string|max:45',
        ]);

        try {
            $project = $request->attributes->get('project');

            Log::info('Payment API: project 信息', [
                'project_id' => $project?->id,
                'project_name' => $project?->name,
                'project_status' => $project?->review_status,
                'has_project' => $project !== null,
            ]);

            $result = app(PayService::class)->createOrder($request->all(), $project);

            Log::info('Payment API: create 返回结果', [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? '',
                'has_pay_url' => !empty($result['pay_url']),
                'has_qr_code' => !empty($result['qr_code']),
                'order_no' => $result['order_no'] ?? '',
            ]);

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'], 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result]);
        } catch (\Exception $e) {
            Log::error('Payment API: create 异常', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function query(Request $request)
    {
        $request->validate([
            'out_trade_no' => 'required|string|max:64',
        ]);

        try {
            $project = $request->attributes->get('project');

            $result = app(PayService::class)->queryOrder(
                $request->input('out_trade_no'),
                $project
            );

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'], 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => $result['order']]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }

    public function close(Request $request)
    {
        $request->validate([
            'out_trade_no' => 'required|string|max:64',
        ]);

        try {
            $project = $request->attributes->get('project');

            $result = app(PayService::class)->closeOrder(
                $request->input('out_trade_no'),
                $project
            );

            if (!$result['success']) {
                return response()->json(['code' => 400, 'message' => $result['message'], 'data' => null], 400);
            }

            return response()->json(['code' => 0, 'message' => 'success', 'data' => null]);
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'message' => $e->getMessage(), 'data' => null], 400);
        }
    }
}
