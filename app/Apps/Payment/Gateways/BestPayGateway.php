<?php

namespace App\Apps\Payment\Gateways;

use GuzzleHttp\Client;

class BestPayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'bestpay';
    }

    public function getChannelName(): string
    {
        return '翼支付';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $requestData = [
                'merchantId' => $config['merchant_id'],
                'outTradeNo' => $params['order_no'],
                'totalAmount' => $amountInFen,
                'subject' => $params['subject'] ?? $params['order_no'],
                'notifyUrl' => $params['notify_url'] ?? '',
                'payType' => $params['pay_method'] ?? 'QRCODE',
                'requestId' => $this->generateChannelOrderNo(),
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/pay/unifiedOrder';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['resultCode'] ?? '') === '0000') {
                $data = $result['resultData'] ?? [];

                return [
                    'success' => true,
                    'channel_order_no' => $data['tradeNo'] ?? '',
                    'pay_url' => $data['payUrl'] ?? '',
                    'qr_code' => $data['qrCode'] ?? '',
                    'error' => '',
                ];
            }

            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => $result['resultMsg'] ?? '下单失败',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $requestData = [
                'merchantId' => $config['merchant_id'],
                'outTradeNo' => $orderNo,
                'requestId' => $this->generateChannelOrderNo(),
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/pay/query';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['resultCode'] ?? '') !== '0000') {
                return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $result['resultMsg'] ?? '查询失败'];
            }

            $data = $result['resultData'] ?? [];

            $statusMap = [
                'INIT' => 'pending',
                'PAYING' => 'pending',
                'SUCCESS' => 'paid',
                'FAIL' => 'closed',
                'REFUND' => 'refunded',
            ];

            $status = $statusMap[$data['tradeStatus'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => isset($data['totalAmount'])
                    ? bcdiv((string) $data['totalAmount'], '100', 2)
                    : null,
                'paid_at' => $data['payTime'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        try {
            $refundAmount = (int) bcmul((string) $params['refund_amount'], '100', 0);

            $requestData = [
                'merchantId' => $config['merchant_id'],
                'outTradeNo' => $params['order_no'],
                'outRefundNo' => $params['refund_no'],
                'refundAmount' => $refundAmount,
                'requestId' => $this->generateChannelOrderNo(),
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/pay/refund';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => ($result['resultCode'] ?? '') === '0000',
                'channel_refund_no' => $result['resultData']['refundNo'] ?? '',
                'error' => ($result['resultCode'] ?? '') !== '0000'
                    ? ($result['resultMsg'] ?? '退款失败')
                    : '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            $data = json_decode($body, true);

            if (!$data) {
                return $this->notifyFail('无效的通知数据');
            }

            if (!$this->rsaVerify($data, $config)) {
                return $this->notifyFail('签名验证失败');
            }

            $statusMap = [
                'SUCCESS' => 'paid',
                'FAIL' => 'closed',
                'REFUND' => 'refunded',
            ];

            $payload = $data['resultData'] ?? $data;
            $status = $statusMap[$payload['tradeStatus'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'order_no' => $payload['outTradeNo'] ?? '',
                'channel_order_no' => $payload['tradeNo'] ?? '',
                'status' => $status,
                'real_amount' => isset($payload['totalAmount'])
                    ? bcdiv((string) $payload['totalAmount'], '100', 2)
                    : null,
                'paid_at' => $payload['payTime'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function buildClient(): Client
    {
        return new Client(['timeout' => 30]);
    }

    private function getApiUrl(array $config): string
    {
        return ($config['sandbox'] ?? false)
            ? 'https://open-sandbox.bestpay.com'
            : 'https://open.bestpay.com';
    }

    private function rsaSign(array $data, array $config): string
    {
        unset($data['sign']);

        ksort($data);

        $signString = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $signString .= "{$key}={$value}&";
            }
        }
        $signString = rtrim($signString, '&');

        $privateKey = openssl_pkey_get_private(file_get_contents($config['private_key_path']));
        openssl_sign($signString, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        openssl_free_key($privateKey);

        return base64_encode($signature);
    }

    private function rsaVerify(array $data, array $config): bool
    {
        $sign = base64_decode($data['sign'] ?? '');
        unset($data['sign']);

        ksort($data);

        $signString = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $signString .= "{$key}={$value}&";
            }
        }
        $signString = rtrim($signString, '&');

        $publicKey = openssl_pkey_get_public(file_get_contents($config['public_key_path']));
        $result = openssl_verify($signString, $sign, $publicKey, OPENSSL_ALGO_SHA256);
        openssl_free_key($publicKey);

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
