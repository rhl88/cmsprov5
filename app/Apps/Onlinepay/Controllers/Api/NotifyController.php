<?php

namespace App\Apps\Onlinepay\Controllers\Api;

use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Services\PayService;
use App\Apps\Onlinepay\Services\RefundService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class NotifyController extends Controller
{
    public function handle(Request $request, $channel)
    {
        try {
            $gateway = GatewayFactory::make($channel);

            $channelConfig = app(PayService::class)->getChannelConfig($channel);

            if (! $channelConfig) {
                Log::error('渠道配置不存在', ['channel' => $channel]);

                return $this->buildChannelFailResponse($channel);
            }

            $notifyResult = $gateway->handleNotify(
                $request->getContent(),
                $request->headers->all(),
                $channelConfig
            );

            if (! $notifyResult['success']) {
                Log::warning('渠道回调验签失败', ['channel' => $channel, 'result' => $notifyResult]);

                return $this->buildChannelFailResponse($channel);
            }

            if (($notifyResult['notify_type'] ?? '') === 'refund') {
                return $this->handleRefundNotify($notifyResult, $channel);
            }

            if (($notifyResult['notify_type'] ?? '') === 'transfer') {
                return $this->handleTransferNotify($notifyResult, $channel);
            }

            $orderNo = $notifyResult['order_no'] ?? '';
            $order = PayOrder::where('out_trade_no', $orderNo)
                ->orWhere('order_no', $orderNo)
                ->first();

            if (! $order) {
                Log::warning('回调订单不存在', ['order_no' => $orderNo, 'channel' => $channel]);

                return $this->buildChannelFailResponse($channel);
            }

            if ($order->status === 1) {
                return $this->buildChannelSuccessResponse($channel);
            }

            $idempotentKey = 'onlinepay:notify:'.$order->order_no;
            if (! Cache::add($idempotentKey, 1, 300)) {
                return $this->buildChannelSuccessResponse($channel);
            }

            DB::transaction(function () use ($order, $notifyResult) {
                $order->refresh();
                if ($order->status === 1) {
                    return;
                }

                $order->update([
                    'status' => 1,
                    'real_amount' => $notifyResult['real_amount'] ?? $order->amount,
                    'channel_order_no' => $notifyResult['channel_order_no'] ?? $order->channel_order_no,
                    'paid_at' => now(),
                ]);
            });

            event(new OrderPaid($order));

            return $this->buildChannelSuccessResponse($channel);
        } catch (\Exception $e) {
            Log::error('处理渠道回调异常', [
                'channel' => $channel,
                'error' => $e->getMessage(),
            ]);

            return $this->buildChannelFailResponse($channel);
        }
    }

    private function buildChannelSuccessResponse(string $channel)
    {
        if ($channel === 'wechat') {
            return response()->json(['code' => 'SUCCESS', 'message' => '成功']);
        }

        if ($channel === 'qqpay') {
            return response('<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>', 200)
                ->header('Content-Type', 'text/xml');
        }

        if ($channel === 'alipay') {
            return response('success', 200);
        }

        return response()->json(['code' => 0, 'message' => 'success']);
    }

    private function handleRefundNotify(array $notifyResult, string $channel)
    {
        try {
            $refundNo = $notifyResult['refund_no'] ?? '';
            $refundStatus = $notifyResult['refund_status'] ?? 'processing';
            $channelRefundNo = $notifyResult['channel_refund_no'] ?? null;

            if (! $refundNo) {
                Log::warning('退款回调缺少退款号', ['channel' => $channel]);

                return $this->buildChannelSuccessResponse($channel);
            }

            app(RefundService::class)->handleRefundCallback($refundNo, $refundStatus, $channelRefundNo);

            return $this->buildChannelSuccessResponse($channel);
        } catch (\Exception $e) {
            Log::error('处理退款回调异常', ['channel' => $channel, 'error' => $e->getMessage()]);

            return $this->buildChannelFailResponse($channel);
        }
    }

    /**
     * 处理商家转账批次回调
     */
    private function handleTransferNotify(array $notifyResult, string $channel)
    {
        try {
            $transferData = $notifyResult['transfer_data'] ?? [];

            if (empty($transferData) || empty($transferData['success'])) {
                Log::warning('转账回调数据无效', ['channel' => $channel, 'transfer_data' => $transferData]);

                return $this->buildChannelFailResponse($channel);
            }

            app(\App\Apps\Onlinepay\Services\TransferService::class)
                ->handleTransferCallback($transferData);

            return $this->buildChannelSuccessResponse($channel);
        } catch (\Exception $e) {
            Log::error('处理转账回调异常', ['channel' => $channel, 'error' => $e->getMessage()]);

            return $this->buildChannelFailResponse($channel);
        }
    }

    private function buildChannelFailResponse(string $channel)
    {
        if ($channel === 'wechat') {
            return response()->json(['code' => 'FAIL', 'message' => '处理失败'], 400);
        }

        if ($channel === 'qqpay') {
            return response('<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[ERROR]]></return_msg></xml>', 200)
                ->header('Content-Type', 'text/xml');
        }

        if ($channel === 'alipay') {
            return response('fail', 200);
        }

        return response()->json(['code' => 400, 'message' => 'fail'], 400);
    }
}
