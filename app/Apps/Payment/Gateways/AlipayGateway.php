<?php

namespace App\Apps\Payment\Gateways;

use Alipay\EasySDK\Kernel\Config;
use Alipay\EasySDK\Kernel\Factory as AlipayFactory;

class AlipayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'alipay';
    }

    public function getChannelName(): string
    {
        return '支付宝';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $this->initClient($config);

            $payMethod = $params['pay_method'] ?? 'page';
            $amount = (string) $params['amount'];

            return match ($payMethod) {
                'page' => $this->createPageOrder($params, $amount),
                'wap' => $this->createWapOrder($params, $amount),
                'facetoface' => $this->createFaceToFaceOrder($params, $amount),
                default => $this->createPageOrder($params, $amount),
            };
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $this->initClient($config);

            $result = AlipayFactory::payment()->common()->query($orderNo);

            $response = $result->body;
            $data = json_decode($response, true);
            $tradeStatus = $data['alipay_trade_query_response']['trade_status'] ?? '';

            $statusMap = [
                'WAIT_BUYER_PAY' => 'pending',
                'TRADE_SUCCESS' => 'paid',
                'TRADE_FINISHED' => 'paid',
                'TRADE_CLOSED' => 'closed',
            ];

            $status = $statusMap[$tradeStatus] ?? 'pending';
            $responseData = $data['alipay_trade_query_response'] ?? [];

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => $responseData['total_amount'] ?? null,
                'paid_at' => $responseData['send_pay_date'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        try {
            $this->initClient($config);

            $result = AlipayFactory::payment()->common()->refund(
                $params['order_no'],
                (string) $params['refund_amount']
            );

            $response = json_decode($result->body, true);
            $refundResponse = $response['alipay_trade_refund_response'] ?? [];

            if (($refundResponse['code'] ?? '') === '10000') {
                return [
                    'success' => true,
                    'channel_refund_no' => $refundResponse['trade_no'] ?? '',
                    'error' => '',
                ];
            }

            return [
                'success' => false,
                'channel_refund_no' => '',
                'error' => $refundResponse['sub_msg'] ?? $refundResponse['msg'] ?? '退款失败',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            parse_str($body, $data);

            if (!$this->verifySign($data, $config)) {
                return $this->notifyFail('签名验证失败');
            }

            $statusMap = [
                'TRADE_SUCCESS' => 'paid',
                'TRADE_FINISHED' => 'paid',
                'TRADE_CLOSED' => 'closed',
            ];

            $tradeStatus = $data['trade_status'] ?? '';

            return [
                'success' => true,
                'order_no' => $data['out_trade_no'] ?? '',
                'channel_order_no' => $data['trade_no'] ?? '',
                'status' => $statusMap[$tradeStatus] ?? 'pending',
                'real_amount' => $data['total_amount'] ?? null,
                'paid_at' => $data['gmt_payment'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function initClient(array $config): void
    {
        $env = $config['_env'] ?? 'sandbox';

        $options = new Config();
        $options->protocol = 'https';
        $options->signType = 'RSA2';
        $options->appId = $config['app_id'];
        $options->merchantPrivateKey = $config['merchant_private_key'];
        $options->alipayPublicKey = $config['alipay_public_key'];
        $options->notifyUrl = $config['notify_url'] ?? '';

        if ($env === 'sandbox') {
            $options->gatewayHost = 'openapi-sandbox.dl.alipaydev.com';
        } else {
            $options->gatewayHost = 'openapi.alipay.com';
        }

        AlipayFactory::setOptions($options);
    }

    private function createPageOrder(array $params, string $amount): array
    {
        $result = AlipayFactory::payment()->page()->pay(
            $params['subject'] ?? $params['order_no'],
            $params['order_no'],
            $amount,
            $params['callback_url'] ?? ''
        );

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result->body ?? '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function createWapOrder(array $params, string $amount): array
    {
        $result = AlipayFactory::payment()->wap()->pay(
            $params['subject'] ?? $params['order_no'],
            $params['order_no'],
            $amount,
            $params['callback_url'] ?? '',
            $params['callback_url'] ?? ''
        );

        return [
            'success' => true,
            'channel_order_no' => '',
            'pay_url' => $result->body ?? '',
            'qr_code' => '',
            'error' => '',
        ];
    }

    private function createFaceToFaceOrder(array $params, string $amount): array
    {
        $result = AlipayFactory::payment()->faceToFace()->pay(
            $params['subject'] ?? $params['order_no'],
            $params['order_no'],
            $amount
        );

        $response = json_decode($result->body, true);
        $qrResponse = $response['alipay_trade_precreate_response'] ?? [];

        return [
            'success' => ($qrResponse['code'] ?? '') === '10000',
            'channel_order_no' => '',
            'pay_url' => '',
            'qr_code' => $qrResponse['qr_code'] ?? '',
            'error' => ($qrResponse['code'] ?? '') !== '10000'
                ? ($qrResponse['sub_msg'] ?? '下单失败')
                : '',
        ];
    }

    private function verifySign(array $data, array $config): bool
    {
        $sign = $data['sign'] ?? '';
        $signType = $data['sign_type'] ?? 'RSA2';
        unset($data['sign'], $data['sign_type']);

        ksort($data);

        $signString = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $signString .= "{$key}={$value}&";
            }
        }
        $signString = rtrim($signString, '&');

        $alipayPublicKey = "-----BEGIN PUBLIC KEY-----\n"
            . wordwrap($config['alipay_public_key'], 64, "\n", true)
            . "\n-----END PUBLIC KEY-----";

        $result = openssl_verify(
            $signString,
            base64_decode($sign),
            $alipayPublicKey,
            $signType === 'RSA2' ? OPENSSL_ALGO_SHA256 : OPENSSL_ALGO_SHA1
        );

        return $result === 1;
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
