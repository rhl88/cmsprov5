<?php

namespace App\Apps\Onlinepay\Controllers\User;

use App\Apps\Onlinepay\Events\OrderPaid;
use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Apps\Onlinepay\Services\PayService;
use App\Enums\AppStatus;
use App\Models\AppModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RechargeController
{
    public function index()
    {
        return view('onlinepay::User.recharge.index');
    }

    public function checkDependency()
    {
        $financeApp = AppModel::where('app_id', 'finance')->first();

        if (! $financeApp || $financeApp->status !== AppStatus::ENABLED) {
            return response()->json(['code' => 1, 'available' => false, 'message' => '系统未开启财务管理，无法使用充值功能']);
        }

        return response()->json(['code' => 0, 'available' => true]);
    }

    private function checkDependencyInternal(): array
    {
        $financeApp = AppModel::where('app_id', 'finance')->first();

        if (! $financeApp || $financeApp->status !== AppStatus::ENABLED) {
            return ['available' => false, 'message' => '系统未开启财务管理，无法使用充值功能'];
        }

        return ['available' => true];
    }

    public function channels()
    {
        $depCheck = $this->checkDependencyInternal();
        if (! $depCheck['available']) {
            return response()->json(['code' => 1, 'message' => $depCheck['message']]);
        }

        $payService = app(PayService::class);
        $allGateways = GatewayFactory::getAvailableGateways();
        $enabledChannels = [];

        foreach ($allGateways as $code => $info) {
            $config = $payService->getChannelConfig($code);
            if ($config) {
                $enabledChannels[] = [
                    'code' => $code,
                    'name' => $info['name'],
                ];
            }
        }

        return response()->json(['code' => 0, 'data' => $enabledChannels]);
    }

    public function create(Request $request)
    {
        $depCheck = $this->checkDependencyInternal();
        if (! $depCheck['available']) {
            return response()->json(['code' => 1, 'message' => $depCheck['message']]);
        }

        $request->validate([
            'amount' => 'required|numeric|min:0.01|max:50000',
            'channel' => 'required|string|in:wechat,alipay,qqpay,unionpay',
        ]);

        $user = auth()->user();
        $amount = (float) $request->input('amount');
        $channel = $request->input('channel');

        $payService = app(PayService::class);
        $channelConfig = $payService->getChannelConfig($channel);

        if (!$channelConfig) {
            return response()->json(['code' => 1, 'message' => '该支付渠道未启用']);
        }

        $outTradeNo = 'RCH' . $user->id . '_' . time() . '_' . mt_rand(1000, 9999);

        $payMethod = $this->resolvePayMethod($channel);

        $result = $payService->createOrder([
            'out_trade_no' => $outTradeNo,
            'channel' => $channel,
            'pay_method' => $payMethod,
            'subject' => '账户充值',
            'body' => '用户自助充值',
            'amount' => $amount,
            'notify_url' => $channelConfig['notify_url'] ?? '',
            'callback_url' => url('/user/onlinepay/recharge'),
            'client_ip' => $request->ip(),
            'user_id' => $user->id,
            'user_type' => 'user',
            'type' => 'recharge',
            'merchant_notify_url' => '',
        ]);

        if (!$result['success']) {
            return response()->json(['code' => 1, 'message' => $result['message'] ?? '创建订单失败']);
        }

        return response()->json([
            'code' => 0,
            'data' => [
                'order_no' => $result['order_no'],
                'pay_url' => $result['pay_url'] ?? null,
                'qr_code' => $result['qr_code'] ?? null,
            ],
        ]);
    }

    public function status(Request $request)
    {
        $request->validate([
            'order_no' => 'required|string',
        ]);

        $user = auth()->user();
        $order = PayOrder::where('order_no', $request->input('order_no'))
            ->where('user_id', $user->id)
            ->where('user_type', 'user')
            ->first();

        if (!$order) {
            return response()->json(['code' => 1, 'message' => '订单不存在']);
        }

        if ($order->status === 0) {
            $this->syncOrderFromChannel($order);
            $order->refresh();
        }

        return response()->json([
            'code' => 0,
            'data' => [
                'order_no' => $order->order_no,
                'status' => $order->status,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'channel' => $order->channel,
                'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
                'create_time' => $order->create_time ? $order->create_time->format('Y-m-d H:i:s') : null,
            ],
        ]);
    }

    private function syncOrderFromChannel(PayOrder $order): void
    {
        $throttleKey = 'onlinepay:status_query:' . $order->order_no;
        if (!Cache::add($throttleKey, 1, 10)) {
            return;
        }

        try {
            $payService = app(PayService::class);
            $channelConfig = $payService->getChannelConfig($order->channel);

            if (!$channelConfig) {
                return;
            }

            $gateway = GatewayFactory::make($order->channel);
            $result = $gateway->queryOrder($order->out_trade_no, $channelConfig);

            if (!$result['success'] || ($result['status'] ?? '') !== 'paid') {
                return;
            }

            $order->refresh();
            if ($order->status === 1) {
                return;
            }

            $paidAt = $result['paid_at'] ?? now();
            if (is_string($paidAt)) {
                try {
                    $paidAt = \Carbon\Carbon::parse($paidAt)->format('Y-m-d H:i:s');
                } catch (\Throwable $e) {
                    $paidAt = now()->format('Y-m-d H:i:s');
                }
            }

            DB::transaction(function () use ($order, $result, $paidAt) {
                $order->refresh();
                if ($order->status === 1) {
                    return;
                }

                $order->update([
                    'status' => 1,
                    'real_amount' => $result['real_amount'] ?? $order->amount,
                    'channel_order_no' => $result['channel_order_no'] ?? $order->channel_order_no,
                    'paid_at' => $paidAt,
                ]);
            });

            $idempotentKey = 'onlinepay:notify:' . $order->order_no;
            Cache::put($idempotentKey, 1, 300);

            event(new OrderPaid($order));
        } catch (\Throwable $e) {
            Log::warning('订单状态主动同步失败', [
                'order_no' => $order->order_no,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function resolvePayMethod(string $channel): string
    {
        return match ($channel) {
            'wechat' => 'native',
            'alipay' => 'facetoface',
            'qqpay' => 'NATIVE',
            'unionpay' => 'gateway',
            default => 'native',
        };
    }
}
