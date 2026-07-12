<?php

namespace App\Apps\Payment\Gateways;

use GuzzleHttp\Client;

class JDPayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'jdpay';
    }

    public function getChannelName(): string
    {
        return '京东支付';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $requestData = [
                'version' => 'V2.0',
                'merchant' => $config['merchant_no'],
                'tradeNum' => $params['order_no'],
                'tradeName' => $params['subject'] ?? $params['order_no'],
                'amount' => $amountInFen,
                'currency' => 'CNY',
                'callbackUrl' => $params['notify_url'] ?? '',
                'notifyUrl' => $params['notify_url'] ?? '',
                'tradeType' => $params['pay_method'] ?? 'GEN',
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/pay';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['resultCode'] ?? '') === '0000') {
                return [
                    'success' => true,
                    'channel_order_no' => $result['tradeNum'] ?? '',
                    'pay_url' => $result['payUrl'] ?? '',
                    'qr_code' => $result['qrCode'] ?? '',
                    'error' => '',
                ];
            }

            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => $result['errMsg'] ?? '下单失败',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $requestData = [
                'version' => 'V2.0',
                'merchant' => $config['merchant_no'],
                'tradeNum' => $orderNo,
                'tradeType' => '0',
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/query';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            $statusMap = [
                '0' => 'pending',
                '1' => 'paid',
                '2' => 'closed',
                '3' => 'refunded',
            ];

            $status = $statusMap[$result['tradeState'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => isset($result['amount'])
                    ? bcdiv((string) $result['amount'], '100', 2)
                    : null,
                'paid_at' => $result['payTime'] ?? null,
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
                'version' => 'V2.0',
                'merchant' => $config['merchant_no'],
                'tradeNum' => $params['order_no'],
                'oTradeNum' => $params['channel_order_no'] ?? '',
                'amount' => $refundAmount,
                'refundNum' => $params['refund_no'],
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/refund';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => ($result['resultCode'] ?? '') === '0000',
                'channel_refund_no' => $result['refundNum'] ?? '',
                'error' => ($result['resultCode'] ?? '') !== '0000'
                    ? ($result['errMsg'] ?? '退款失败')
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
                '0' => 'pending',
                '1' => 'paid',
                '2' => 'closed',
            ];

            $status = $statusMap[$data['tradeState'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'order_no' => $data['tradeNum'] ?? '',
                'channel_order_no' => $data['jdTradeNum'] ?? '',
                'status' => $status,
                'real_amount' => isset($data['amount'])
                    ? bcdiv((string) $data['amount'], '100', 2)
                    : null,
                'paid_at' => $data['payTime'] ?? null,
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
            ? 'https://h5pay.jd.com/jdpay/sandbox'
            : 'https://h5pay.jd.com/jdpay';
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
