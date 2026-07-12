<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Onlinepay\Gateways\GatewayFactory;
use App\Apps\Onlinepay\Models\PayOrder;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\Log;

class PayService
{
    public function createOrder(array $data): array
    {
        $existingOrder = PayOrder::where('out_trade_no', $data['out_trade_no'])->first();

        if ($existingOrder) {
            return [
                'success' => true,
                'order_no' => $existingOrder->order_no,
                'pay_url' => null,
                'qr_code' => null,
                'message' => '订单已存在',
            ];
        }

        $channel = $data['channel'] ?? '';
        $channelConfig = $this->getChannelConfig($channel);

        if (! $channelConfig) {
            return ['success' => false, 'message' => '支付渠道未配置或未启用'];
        }

        $gateway = GatewayFactory::make($channel);

        $gatewayResult = $gateway->createOrder([
            'order_no' => $data['out_trade_no'],
            'out_trade_no' => $data['out_trade_no'],
            'amount' => $data['amount'],
            'subject' => $data['subject'] ?? '',
            'body' => $data['body'] ?? '',
            'pay_method' => $data['pay_method'] ?? 'native',
            'notify_url' => $data['notify_url'] ?? $channelConfig['notify_url'] ?? '',
            'callback_url' => $data['callback_url'] ?? '',
            'client_ip' => $data['client_ip'] ?? request()->ip(),
            'openid' => $data['openid'] ?? '',
        ], $channelConfig);

        if (! $gatewayResult['success']) {
            return ['success' => false, 'message' => $gatewayResult['error'] ?? '下单失败'];
        }

        $orderNo = config('apps.onlinepay.order_prefix', 'ONL')
            .date('YmdHis')
            .mt_rand(1000, 9999);

        $order = PayOrder::create([
            'order_no' => $orderNo,
            'out_trade_no' => $data['out_trade_no'],
            'channel' => $channel,
            'pay_method' => $data['pay_method'] ?? 'native',
            'subject' => $data['subject'] ?? '',
            'body' => $data['body'] ?? null,
            'amount' => $data['amount'],
            'client_ip' => $data['client_ip'] ?? null,
            'notify_url' => $data['merchant_notify_url'] ?? $data['notify_url'] ?? null,
            'callback_url' => $data['callback_url'] ?? null,
            'pay_url' => $gatewayResult['pay_url'] ?? $gatewayResult['qr_code'] ?? null,
            'expired_at' => now()->addMinutes(config('apps.onlinepay.order_timeout', 30)),
            'status' => 0,
            'user_id' => $data['user_id'] ?? null,
            'user_type' => $data['user_type'] ?? null,
            'type' => $data['type'] ?? 'payment',
        ]);

        return [
            'success' => true,
            'order_no' => $order->order_no,
            'pay_url' => $gatewayResult['pay_url'] ?? null,
            'qr_code' => $gatewayResult['qr_code'] ?? $gatewayResult['pay_url'] ?? null,
        ];
    }

    public function queryOrder(string $orderNo): array
    {
        $order = PayOrder::where('order_no', $orderNo)
            ->orWhere('out_trade_no', $orderNo)
            ->first();

        if (! $order) {
            return ['success' => false, 'message' => '订单不存在'];
        }

        return [
            'success' => true,
            'order' => [
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'channel' => $order->channel,
                'amount' => $order->amount,
                'real_amount' => $order->real_amount,
                'pay_method' => $order->pay_method,
                'status' => $order->status,
                'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
                'create_time' => $order->create_time ? $order->create_time->format('Y-m-d H:i:s') : null,
            ],
        ];
    }

    public function closeOrder(string $orderNo): array
    {
        $order = PayOrder::where('order_no', $orderNo)
            ->where('status', 0)
            ->first();

        if (! $order) {
            return ['success' => false, 'message' => '待支付订单不存在'];
        }

        $channelConfig = $this->getChannelConfig($order->channel);

        if ($channelConfig) {
            try {
                $gateway = GatewayFactory::make($order->channel);
                $gateway->closeOrder($order->out_trade_no, $channelConfig);
            } catch (\Throwable $e) {
                Log::warning('关闭渠道订单失败', ['order_no' => $order->order_no, 'error' => $e->getMessage()]);
            }
        }

        $order->update(['status' => 2]);

        return ['success' => true, 'message' => '订单已关闭'];
    }

    public function getChannelConfig(string $channel): ?array
    {
        $enabledItem = ConfigItem::where('code', 'app_onlinepay_'.$channel.'_enabled')->first();

        if (! $enabledItem || $enabledItem->value !== '1') {
            return null;
        }

        $configMap = $this->getConfigMap($channel);
        $config = [];

        foreach ($configMap as $key => $itemCode) {
            $item = ConfigItem::where('code', $itemCode)->first();
            $config[$key] = $item ? $item->value : '';
        }

        return $config;
    }

    private function getConfigMap(string $channel): array
    {
        return match ($channel) {
            'wechat' => [
                'mch_id' => 'app_onlinepay_wechat_mch_id',
                'app_id' => 'app_onlinepay_wechat_app_id',
                'api_v3_key' => 'app_onlinepay_wechat_api_v3_key',
                'merchant_cert_serial_no' => 'app_onlinepay_wechat_merchant_cert_serial_no',
                'merchant_private_key_path' => 'app_onlinepay_wechat_merchant_private_key_path',
                'wechat_public_key_id' => 'app_onlinepay_wechat_public_key_id',
                'wechat_public_key_path' => 'app_onlinepay_wechat_public_key_path',
                'notify_url' => 'app_onlinepay_wechat_notify_url',
            ],
            'alipay' => [
                'app_id' => 'app_onlinepay_alipay_app_id',
                'merchant_private_key' => 'app_onlinepay_alipay_merchant_private_key',
                'alipay_public_key' => 'app_onlinepay_alipay_public_key',
                'notify_url' => 'app_onlinepay_alipay_notify_url',
                'return_url' => 'app_onlinepay_alipay_return_url',
                'sandbox' => 'app_onlinepay_alipay_sandbox',
            ],
            'qqpay' => [
                'app_id' => 'app_onlinepay_qqpay_app_id',
                'mch_id' => 'app_onlinepay_qqpay_mch_id',
                'api_key' => 'app_onlinepay_qqpay_api_key',
                'op_user_passwd' => 'app_onlinepay_qqpay_op_user_passwd',
                'notify_url' => 'app_onlinepay_qqpay_notify_url',
            ],
            'unionpay' => [
                'mer_id' => 'app_onlinepay_unionpay_mer_id',
                'cert_id' => 'app_onlinepay_unionpay_cert_id',
                'private_key_path' => 'app_onlinepay_unionpay_private_key_path',
                'public_key_path' => 'app_onlinepay_unionpay_public_key_path',
                'notify_url' => 'app_onlinepay_unionpay_notify_url',
                'front_url' => 'app_onlinepay_unionpay_front_url',
                'sandbox' => 'app_onlinepay_unionpay_sandbox',
            ],
            default => [],
        };
    }
}
