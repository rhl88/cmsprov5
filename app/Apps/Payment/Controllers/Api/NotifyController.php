<?php

namespace App\Apps\Payment\Controllers\Api;

use App\Apps\Payment\Events\OrderPaid;
use App\Apps\Payment\Gateways\GatewayFactory;
use App\Apps\Payment\Models\PayChannelConfig;
use App\Apps\Payment\Models\PayOrder;
use App\Apps\Payment\Models\PayOrderLog;
use App\Apps\Payment\Services\EncryptionService;
use App\Apps\Payment\Services\NotifyService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class NotifyController extends Controller
{
    public function handle(Request $request, $channel)
    {
        $rawBody = $request->getContent();
        $headers = $request->headers->all();

        Log::info('Payment NotifyController: 收到渠道回调', [
            'channel' => $channel,
            'method' => $request->method(),
            'content_type' => $request->header('Content-Type'),
            'body_length' => strlen($rawBody),
            'body_preview' => substr($rawBody, 0, 200),
            'uri' => $request->getRequestUri(),
        ]);

        try {
            $gateway = GatewayFactory::make($channel);

            Log::info('Payment NotifyController: 网关实例已创建', [
                'channel' => $channel,
                'gateway_class' => get_class($gateway),
            ]);

            $channelConfig = PayChannelConfig::whereHas('channel', function ($query) use ($channel) {
                $query->where('code', $channel);
            })->first();

            if (!$channelConfig) {
                Log::error('Payment NotifyController: 渠道配置不存在', ['channel' => $channel]);
                return response('config not found', 400);
            }

            Log::info('Payment NotifyController: 渠道配置已找到', [
                'channel' => $channel,
                'config_id' => $channelConfig->id,
                'env' => $channelConfig->env,
            ]);

            $decryptedConfig = app(EncryptionService::class)->decrypt($channelConfig->config);

            Log::info('Payment NotifyController: 配置已解密', [
                'channel' => $channel,
                'config_keys' => array_keys($decryptedConfig),
            ]);

            $notifyResult = $gateway->handleNotify(
                $rawBody,
                $headers,
                $decryptedConfig
            );

            Log::info('Payment NotifyController: 网关验签结果', [
                'channel' => $channel,
                'success' => $notifyResult['success'] ?? false,
                'order_no' => $notifyResult['order_no'] ?? '',
                'status' => $notifyResult['status'] ?? '',
                'error' => $notifyResult['error'] ?? '',
                'notify_type' => $notifyResult['notify_type'] ?? 'payment',
            ]);

            if (!$notifyResult['success']) {
                Log::warning('Payment NotifyController: 渠道回调验签失败', ['channel' => $channel, 'result' => $notifyResult]);
                return $this->buildChannelFailResponse($channel);
            }

            if (($notifyResult['notify_type'] ?? '') === 'refund') {
                return $this->handleRefundCallback($notifyResult, $channel);
            }

            $orderNo = $notifyResult['order_no'] ?? '';
            $order = PayOrder::where('order_no', $orderNo)
                ->orWhere('out_trade_no', $orderNo)
                ->first();

            if (!$order) {
                Log::warning('Payment NotifyController: 回调订单不存在', [
                    'order_no' => $orderNo,
                    'channel' => $channel,
                    'existing_orders' => PayOrder::where('out_trade_no', $orderNo)->exists() ? 'found_by_out_trade_no' : 'not_found',
                ]);
                return $this->buildChannelFailResponse($channel);
            }

            Log::info('Payment NotifyController: 订单已找到', [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
                'current_status' => $order->status,
                'out_trade_no' => $order->out_trade_no ?? '',
            ]);

            if ($order->status === 1) {
                Log::info('Payment NotifyController: 订单已是支付状态，跳过重复处理', ['order_no' => $orderNo]);
                return $this->buildChannelSuccessResponse($channel);
            }

            $idempotentKey = 'payment:notify:' . $order->order_no;
            if (!Cache::add($idempotentKey, 1, 300)) {
                Log::info('Payment NotifyController: 幂等锁获取失败，可能正在处理中', ['order_no' => $orderNo]);
                return $this->buildChannelSuccessResponse($channel);
            }

            Log::info('Payment NotifyController: 开始更新订单状态', [
                'order_no' => $orderNo,
                'from_status' => $order->status,
                'to_status' => 1,
                'real_amount' => $notifyResult['real_amount'] ?? null,
                'channel_order_no' => $notifyResult['channel_order_no'] ?? '',
            ]);

            $order->update([
                'status' => 1,
                'real_amount' => $notifyResult['real_amount'] ?? $order->amount,
                'channel_order_no' => $notifyResult['channel_order_no'] ?? $order->channel_order_no,
                'paid_at' => $notifyResult['paid_at'] ?? now(),
            ]);

            Log::info('Payment NotifyController: 订单状态已更新为支付成功', [
                'order_no' => $orderNo,
                'new_status' => $order->fresh()->status,
            ]);

            PayOrderLog::create([
                'order_id' => $order->id,
                'from_status' => 0,
                'to_status' => 1,
                'action' => 'notify_paid',
                'remark' => '渠道回调确认支付成功',
            ]);

            event(new OrderPaid($order));

            Log::info('Payment NotifyController: OrderPaid事件已触发，开始发送通知', [
                'order_no' => $orderNo,
            ]);

            try {
                $freshOrder = $order->fresh();
                $payclientNotifyUrl = config('apps.payclient.server_url', url('/')) . '/api/payclient/notify';

                app(NotifyService::class)->sendPaymentNotificationToUrl(
                    $freshOrder,
                    $payclientNotifyUrl,
                    ['channel_order_no' => $notifyResult['channel_order_no'] ?? '']
                );

                Log::info('Payment NotifyController: 通知记录已创建并开始发送', [
                    'order_no' => $orderNo,
                    'target_url' => $payclientNotifyUrl,
                ]);
            } catch (\Throwable $e) {
                Log::error('Payment NotifyController: 发送通知失败（不影响订单状态）', [
                    'order_no' => $orderNo,
                    'error' => $e->getMessage(),
                    'file' => $e->getFile() . ':' . $e->getLine(),
                ]);
            }

            return $this->buildChannelSuccessResponse($channel);
        } catch (\Throwable $e) {
            Log::error('Payment NotifyController: 处理渠道回调异常', [
                'channel' => $channel,
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->buildChannelFailResponse($channel);
        }
    }

    private function handleRefundCallback(array $notifyResult, string $channel)
    {
        Log::info('Payment NotifyController: 处理退款回调', [
            'channel' => $channel,
            'refund_no' => $notifyResult['refund_no'] ?? '',
            'refund_status' => $notifyResult['refund_status'] ?? '',
        ]);

        return $this->buildChannelSuccessResponse($channel);
    }

    private function buildChannelSuccessResponse(string $channel)
    {
        if (in_array($channel, ['wechat', 'qqpay'])) {
            return response('<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>', 200)
                ->header('Content-Type', 'text/xml');
        }

        if (in_array($channel, ['alipay'])) {
            return response('success', 200);
        }

        return response()->json(['code' => 0, 'message' => 'success']);
    }

    private function buildChannelFailResponse(string $channel)
    {
        if (in_array($channel, ['wechat', 'qqpay'])) {
            return response('<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[ERROR]]></return_msg></xml>', 200)
                ->header('Content-Type', 'text/xml');
        }

        if (in_array($channel, ['alipay'])) {
            return response('fail', 200);
        }

        return response()->json(['code' => 400, 'message' => 'fail'], 400);
    }
}
