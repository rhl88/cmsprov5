<?php

namespace App\Apps\Payclient\Controllers\Api;

use App\Apps\Payclient\Services\NotifyHandlerService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

class NotifyController extends Controller
{
    public function handle(Request $request)
    {
        $rawBody = $request->getContent();
        $data = $request->all();

        Log::info('Payclient NotifyController: 收到通知请求', [
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'content_type' => $request->header('Content-Type'),
            'body_length' => strlen($rawBody),
            'body_preview' => substr($rawBody, 0, 300),
            'data_keys' => array_keys($data),
            'has_type' => isset($data['type']),
            'has_order_no' => isset($data['order_no']),
            'has_out_trade_no' => isset($data['out_trade_no']),
            'has_sign' => isset($data['sign']),
            'ip' => $request->ip(),
        ]);

        try {
            if ($this->isWechatRawCallback($data, $rawBody)) {
                return $this->forwardToPaymentGateway($request, $rawBody);
            }

            $result = app(NotifyHandlerService::class)->handle($data);

            Log::info('Payclient NotifyController: 通知处理完成', [
                'success' => $result['success'] ?? false,
                'message' => $result['message'] ?? '',
            ]);

            if ($result['success']) {
                return response('success', 200);
            }

            return response('fail: ' . $result['message'], 400);
        } catch (\Throwable $e) {
            Log::error('Payclient NotifyController: 通知处理异常', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => substr($e->getTraceAsString(), 0, 1000),
            ]);

            return response('fail: ' . $e->getMessage(), 500);
        }
    }

    private function isWechatRawCallback(array $data, string $rawBody): bool
    {
        $hasWechatFields = isset($data['id']) && isset($data['event_type']) && isset($data['resource']);
        $hasPaymentSign = isset($data['type']) && isset($data['sign']);

        if ($hasWechatFields && !$hasPaymentSign) {
            Log::info('Payclient NotifyController: 检测到微信原始回调，将转发给 Payment 网关处理');
            return true;
        }

        return false;
    }

    private function forwardToPaymentGateway(Request $request, string $rawBody)
    {
        $paymentUrl = config('apps.payclient.server_url', url('/')) . '/api/payment/v1/notify/wechat';

        Log::info('Payclient NotifyController: 转发微信回调到 Payment 网关', [
            'target_url' => $paymentUrl,
            'body_length' => strlen($rawBody),
        ]);

        try {
            $wechatHeaders = [];
            foreach (['wechatpay-signature', 'wechatpay-timestamp', 'wechatpay-nonce', 'wechatpay-serial', 'wechatpay-nonce-str'] as $header) {
                $value = $request->header($header);
                if ($value) {
                    $wechatHeaders[$header] = is_array($value) ? $value[0] : $value;
                }
            }

            $response = \Http::withHeaders(array_merge([
                'Content-Type' => 'application/json',
            ], $wechatHeaders))
                ->timeout(15)
                ->post($paymentUrl, $rawBody);

            Log::info('Payclient NotifyController: Payment 网关响应（微信回调转发）', [
                'http_status' => $response->status(),
                'body' => substr($response->body(), 0, 300),
            ]);

            return response($response->body(), $response->status())
                ->withHeaders(['Content-Type' => $response->header('Content-Type') ?: 'application/json']);
        } catch (\Throwable $e) {
            Log::error('Payclient NotifyController: 转发微信回调到 Payment 失败', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return response('<xml><return_code><![CDATA[FAIL]]></return_code></xml>', 200)
                ->header('Content-Type', 'text/xml');
        }
    }
}
