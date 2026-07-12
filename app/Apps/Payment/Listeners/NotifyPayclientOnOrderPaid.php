<?php

namespace App\Apps\Payment\Listeners;

use App\Apps\Payment\Events\OrderPaid;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyPayclientOnOrderPaid
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order;

        Log::info('Payment Listener NotifyPayclient: 开始通知 Payclient 支付结果', [
            'order_no' => $order->order_no,
            'out_trade_no' => $order->out_trade_no ?? '',
            'status' => $order->status,
        ]);

        if (empty($order->out_trade_no)) {
            Log::warning('Payment Listener NotifyPayclient: 订单缺少 out_trade_no，跳过通知', [
                'order_id' => $order->id,
                'order_no' => $order->order_no,
            ]);
            return;
        }

        try {
            $payclientNotifyUrl = config('apps.payclient.server_url', url('/')) . '/api/payclient/notify';

            $notifyData = [
                'type' => 'payment',
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no,
                'real_amount' => (string) ($order->real_amount ?? $order->amount),
                'fee_amount' => (string) ($order->fee_amount ?? 0),
                'settlement_amount' => (string) ($order->settlement_amount ?? $order->real_amount ?? $order->amount),
                'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
                'channel_order_no' => $order->channel_order_no ?? '',
            ];

            $credentials = $this->getPayclientCredentials();

            if (empty($credentials['app_id']) || empty($credentials['app_secret'])) {
                Log::error('Payment Listener NotifyPayclient: 无法获取 Payclient 凭证，无法签名', [
                    'order_no' => $order->order_no,
                    'has_app_id' => !empty($credentials['app_id']),
                    'has_app_secret' => !empty($credentials['app_secret']),
                ]);
                return;
            }

            $notifyData['app_id'] = $credentials['app_id'];
            $notifyData['nonce'] = bin2hex(random_bytes(16));
            $notifyData['timestamp'] = (string) time();
            $notifyData['sign'] = $this->generateSign($notifyData, $credentials['app_secret']);

            Log::info('Payment Listener NotifyPayclient: 发送支付通知到 Payclient', [
                'url' => $payclientNotifyUrl,
                'out_trade_no' => $order->out_trade_no,
                'data_keys' => array_keys($notifyData),
            ]);

            $response = Http::timeout(10)->post($payclientNotifyUrl, $notifyData);

            Log::info('Payment Listener NotifyClient: Payclient 响应', [
                'out_trade_no' => $order->out_trade_no,
                'http_status' => $response->status(),
                'body' => substr($response->body(), 0, 500),
            ]);

            if ($response->status() !== 200 || trim($response->body()) !== 'success') {
                Log::warning('Payment Listener NotifyPayclient: Payclient 返回非成功状态', [
                    'out_trade_no' => $order->out_trade_no,
                    'http_status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Payment Listener NotifyPayclient: 通知 Payclient 失败', [
                'order_no' => $order->order_no,
                'out_trade_no' => $order->out_trade_no ?? '',
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);
        }
    }

    private function getPayclientCredentials(): array
    {
        try {
            $configModel = \DB::table('app_payclient_config')
                ->where('config_key', 'app_secret')
                ->first();

            if (!$configModel) {
                Log::warning('Payment Listener NotifyPayclient: app_payclient_config 中未找到 app_secret');
                return ['app_id' => '', 'app_secret' => ''];
            }

            $appIdRow = \DB::table('app_payclient_config')
                ->where('config_key', 'app_id')
                ->first();

            $appId = $appIdRow ? $appIdRow->config_value : '';

            $encryptedSecret = $configModel->config_value;
            $decryptedSecret = \Crypt::decryptString($encryptedSecret);

            Log::info('Payment Listener NotifyPayclient: 成功获取 Payclient 凭证', [
                'app_id' => substr($appId, 0, 20) . '...',
                'has_app_secret' => !empty($decryptedSecret),
            ]);

            return [
                'app_id' => $appId,
                'app_secret' => $decryptedSecret,
            ];
        } catch (\Throwable $e) {
            Log::error('Payment Listener NotifyPayclient: 获取 Payclient 凭证失败', [
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);
            return ['app_id' => '', 'app_secret' => ''];
        }
    }

    private function generateSign(array $data, string $secret): string
    {
        unset($data['sign']);

        ksort($data);

        $signString = http_build_query($data) . '&key=' . $secret;

        Log::info('Payment Listener NotifyPayclient: 生成签名', [
            'sign_string_preview' => substr($signString, 0, 100) . '...',
            'algorithm' => 'HMAC-SHA256',
        ]);

        return hash_hmac('sha256', $signString, $secret);
    }
}
