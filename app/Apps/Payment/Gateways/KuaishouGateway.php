<?php

namespace App\Apps\Payment\Gateways;

use GuzzleHttp\Client;

class KuaishouGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'kuaishoupay';
    }

    public function getChannelName(): string
    {
        return '快手支付';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $requestData = [
                'app_id' => $config['app_id'],
                'out_order_no' => $params['order_no'],
                'total_amount' => $amountInFen,
                'subject' => $params['subject'] ?? $params['order_no'],
                'notify_url' => $params['notify_url'] ?? '',
                'pay_type' => $params['pay_method'] ?? 'QR_CODE',
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);
            $requestData['timestamp'] = time();

            $apiUrl = $this->getApiUrl($config) . '/api/v1/pay/create';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['result'] ?? -1) === 1) {
                $data = $result['data'] ?? [];

                return [
                    'success' => true,
                    'channel_order_no' => $data['order_no'] ?? '',
                    'pay_url' => $data['pay_url'] ?? '',
                    'qr_code' => $data['qr_code'] ?? '',
                    'error' => '',
                ];
            }

            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => $result['error_msg'] ?? '下单失败',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $requestData = [
                'app_id' => $config['app_id'],
                'out_order_no' => $orderNo,
                'timestamp' => time(),
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/v1/pay/query';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['result'] ?? -1) !== 1) {
                return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $result['error_msg'] ?? '查询失败'];
            }

            $data = $result['data'] ?? [];

            $statusMap = [
                'INIT' => 'pending',
                'PROCESSING' => 'pending',
                'SUCCESS' => 'paid',
                'FAIL' => 'closed',
                'REFUND' => 'refunded',
            ];

            $status = $statusMap[$data['order_status'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'real_amount' => isset($data['total_amount'])
                    ? bcdiv((string) $data['total_amount'], '100', 2)
                    : null,
                'paid_at' => $data['pay_time'] ?? null,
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
                'app_id' => $config['app_id'],
                'out_order_no' => $params['order_no'],
                'out_refund_no' => $params['refund_no'],
                'refund_amount' => $refundAmount,
                'reason' => $params['reason'] ?? '退款',
                'timestamp' => time(),
            ];

            $requestData['sign'] = $this->rsaSign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/v1/pay/refund';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => ($result['result'] ?? -1) === 1,
                'channel_refund_no' => $result['data']['refund_no'] ?? '',
                'error' => ($result['result'] ?? -1) !== 1
                    ? ($result['error_msg'] ?? '退款失败')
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

            $payload = $data['data'] ?? $data;
            $orderStatus = $payload['order_status'] ?? '';

            return [
                'success' => true,
                'order_no' => $payload['out_order_no'] ?? '',
                'channel_order_no' => $payload['order_no'] ?? '',
                'status' => $statusMap[$orderStatus] ?? 'pending',
                'real_amount' => isset($payload['total_amount'])
                    ? bcdiv((string) $payload['total_amount'], '100', 2)
                    : null,
                'paid_at' => $payload['pay_time'] ?? null,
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
            ? 'https://open-sandbox.kuaishou.com'
            : 'https://open.kuaishou.com';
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
