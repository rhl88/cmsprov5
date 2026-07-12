<?php

namespace App\Apps\Payment\Gateways;

use Stripe\Checkout\Session;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'stripe';
    }

    public function getChannelName(): string
    {
        return 'Stripe';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            Stripe::setApiKey($config['secret_key']);

            $payMethod = $params['pay_method'] ?? 'checkout';

            if ($payMethod === 'checkout') {
                return $this->createCheckoutSession($params, $config);
            }

            return $this->createPaymentIntent($params, $config);
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            Stripe::setApiKey($config['secret_key']);

            $paymentIntents = PaymentIntent::all([
                'metadata' => ['order_no' => $orderNo],
                'limit' => 1,
            ]);

            $paymentIntent = $paymentIntents->data[0] ?? null;

            if (!$paymentIntent) {
                return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => '订单不存在'];
            }

            $statusMap = [
                'requires_payment_method' => 'pending',
                'requires_confirmation' => 'pending',
                'requires_action' => 'pending',
                'processing' => 'pending',
                'succeeded' => 'paid',
                'canceled' => 'closed',
            ];

            $status = $statusMap[$paymentIntent->status] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => $paymentIntent->amount_received
                    ? $this->formatStripeAmount($paymentIntent->amount_received, $paymentIntent->currency)
                    : null,
                'paid_at' => $paymentIntent->status === 'succeeded'
                    ? date('Y-m-d H:i:s', $paymentIntent->created)
                    : null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        try {
            Stripe::setApiKey($config['secret_key']);

            $refundParams = [
                'payment_intent' => $params['channel_order_no'],
                'metadata' => [
                    'refund_no' => $params['refund_no'],
                ],
            ];

            if (isset($params['refund_amount'])) {
                $refundParams['amount'] = $this->toStripeAmount($params['refund_amount'], $params['currency'] ?? 'usd');
            }

            $refund = Refund::create($refundParams);

            return [
                'success' => $refund->status !== 'failed',
                'channel_refund_no' => $refund->id,
                'error' => $refund->status === 'failed' ? '退款失败' : '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            Stripe::setApiKey($config['secret_key']);

            $sigHeader = $headers['stripe-signature'][0] ?? '';
            $event = Webhook::constructEvent($body, $sigHeader, $config['webhook_secret']);

            $statusMap = [
                'payment_intent.succeeded' => 'paid',
                'payment_intent.canceled' => 'closed',
                'charge.refunded' => 'refunded',
            ];

            $status = $statusMap[$event->type] ?? 'pending';

            $paymentIntent = $event->data->object;

            return [
                'success' => true,
                'order_no' => $paymentIntent->metadata->order_no ?? '',
                'channel_order_no' => $paymentIntent->id ?? '',
                'status' => $status,
                'real_amount' => isset($paymentIntent->amount_received)
                    ? $this->formatStripeAmount($paymentIntent->amount_received, $paymentIntent->currency ?? 'usd')
                    : null,
                'paid_at' => $event->type === 'payment_intent.succeeded'
                    ? date('Y-m-d H:i:s', $paymentIntent->created ?? time())
                    : null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function createCheckoutSession(array $params, array $config): array
    {
        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => $params['currency'] ?? 'usd',
                    'product_data' => [
                        'name' => $params['subject'] ?? $params['order_no'],
                    ],
                    'unit_amount' => $this->toStripeAmount($params['amount'], $params['currency'] ?? 'usd'),
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => $params['callback_url'] ?? '',
            'cancel_url' => $params['callback_url'] ?? '',
            'metadata' => [
                'order_no' => $params['order_no'],
            ],
        ]);

        return [
            'success' => true,
            'channel_order_no' => $session->payment_intent ?? '',
            'pay_url' => $session->url,
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function createPaymentIntent(array $params, array $config): array
    {
        $paymentIntent = PaymentIntent::create([
            'amount' => $this->toStripeAmount($params['amount'], $params['currency'] ?? 'usd'),
            'currency' => $params['currency'] ?? 'usd',
            'metadata' => [
                'order_no' => $params['order_no'],
            ],
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
        ]);

        return [
            'success' => true,
            'channel_order_no' => $paymentIntent->id,
            'pay_url' => '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function toStripeAmount(string $amount, string $currency): int
    {
        $zeroDecimalCurrencies = ['bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof'];

        $currency = strtolower($currency);

        if (in_array($currency, $zeroDecimalCurrencies, true)) {
            return (int) $amount;
        }

        return (int) bcmul($amount, '100', 0);
    }

    private function formatStripeAmount(int $amount, string $currency): string
    {
        $zeroDecimalCurrencies = ['bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof'];

        $currency = strtolower($currency);

        if (in_array($currency, $zeroDecimalCurrencies, true)) {
            return (string) $amount;
        }

        return bcdiv((string) $amount, '100', 2);
    }

    private function notifyFail(string $error): array
    {
        return [
            'success' => false,
            'order_no' => '',
            'channel_order_no' => '',
            'status' => 'pending',
            'real_amount' => null,
            'paid_at' => null,
            'error' => $error,
        ];
    }
}
