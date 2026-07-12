<?php

namespace App\Apps\Onlinepay\Services;

use App\Apps\Onlinepay\Models\PayOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NotifyService
{
    public function sendPaymentNotification(PayOrder $order): void
    {
        if (! $order->notify_url) {
            return;
        }

        $payload = [
            'order_no' => $order->order_no,
            'out_trade_no' => $order->out_trade_no,
            'channel' => $order->channel,
            'amount' => $order->amount,
            'real_amount' => $order->real_amount,
            'status' => $order->status,
            'paid_at' => $order->paid_at ? $order->paid_at->format('Y-m-d H:i:s') : null,
        ];

        $this->send($order->notify_url, $payload, $order->order_no);
    }

    public function sendRefundNotification(PayOrder $order): void
    {
        if (! $order->notify_url) {
            return;
        }

        $payload = [
            'order_no' => $order->order_no,
            'out_trade_no' => $order->out_trade_no,
            'channel' => $order->channel,
            'event' => 'refund',
        ];

        $this->send($order->notify_url, $payload, $order->order_no);
    }

    private function send(string $url, array $payload, string $orderNo): void
    {
        if (! $this->isSafeUrl($url)) {
            Log::error('支付通知URL不合法，拒绝发送', ['order_no' => $orderNo, 'url' => $url]);

            return;
        }

        $maxRetry = config('apps.onlinepay.notify_max_retry', 5);

        for ($attempt = 0; $attempt <= $maxRetry; $attempt++) {
            try {
                $response = Http::timeout(10)->post($url, $payload);

                if ($response->successful()) {
                    Log::info('支付通知发送成功', ['order_no' => $orderNo, 'url' => $url]);

                    return;
                }
            } catch (\Throwable $e) {
                Log::warning('支付通知发送失败', [
                    'order_no' => $orderNo,
                    'attempt' => $attempt + 1,
                    'error' => $e->getMessage(),
                ]);
            }

            if ($attempt < $maxRetry) {
                sleep(min(pow(2, $attempt) * 60, 300));
            }
        }

        Log::error('支付通知最终发送失败', ['order_no' => $orderNo, 'url' => $url]);
    }

    private function isSafeUrl(string $url): bool
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (! $host) {
            return false;
        }

        $resolvedIp = gethostbyname($host);
        if ($resolvedIp === $host) {
            return false;
        }

        $blockedPrefixes = ['127.', '10.', '0.', '169.254.', '::1', 'fc', 'fd'];
        foreach ($blockedPrefixes as $prefix) {
            if (str_starts_with($resolvedIp, $prefix)) {
                return false;
            }
        }

        if (preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $resolvedIp)) {
            return false;
        }

        if (preg_match('/^192\.168\./', $resolvedIp)) {
            return false;
        }

        return true;
    }
}
