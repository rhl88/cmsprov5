<?php

namespace App\Apps\Payment\Gateways;

use GuzzleHttp\Client;

class DouyinGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'douyinpay';
    }

    public function getChannelName(): string
    {
        return '抖音支付';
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
                'body' => $params['body'] ?? '',
                'valid_time' => $params['valid_time'] ?? 1800,
                'notify_url' => $params['notify_url'] ?? '',
                'cp_extra' => $params['cp_extra'] ?? '',
                'order_entry_schema' => $params['pay_method'] ?? 'QR_CODE',
            ];

            $requestData['sign'] = $this->sha256Sign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/apps/ecpay/v1/create_order';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['err_no'] ?? -1) === 0) {
                $data = $result['data'] ?? [];

                return [
                    'success' => true,
                    'channel_order_no' => $data['order_id'] ?? '',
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
                'error' => $result['err_tips'] ?? '下单失败',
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
            ];

            $requestData['sign'] = $this->sha256Sign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/apps/ecpay/v1/query_order';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            if (($result['err_no'] ?? -1) !== 0) {
                return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $result['err_tips'] ?? '查询失败'];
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
            ];

            $requestData['sign'] = $this->sha256Sign($requestData, $config);

            $apiUrl = $this->getApiUrl($config) . '/api/apps/ecpay/v1/create_refund';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['json' => $requestData]);

            $result = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => ($result['err_no'] ?? -1) === 0,
                'channel_refund_no' => $result['data']['refund_id'] ?? '',
                'error' => ($result['err_no'] ?? -1) !== 0
                    ? ($result['err_tips'] ?? '退款失败')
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

            if (!$this->sha256Verify($data, $config)) {
                return $this->notifyFail('签名验证失败');
            }

            $statusMap = [
                'SUCCESS' => 'paid',
                'FAIL' => 'closed',
                'REFUND' => 'refunded',
            ];

            $payload = $data['payload'] ?? $data;
            $orderStatus = $payload['status'] ?? $payload['order_status'] ?? '';

            return [
                'success' => true,
                'order_no' => $payload['out_order_no'] ?? '',
                'channel_order_no' => $payload['order_id'] ?? '',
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
            ? 'https://open-sandbox.douyin.com'
            : 'https://open.douyin.com';
    }

    private function sha256Sign(array $data, array $config): string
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

        return hash_hmac('sha256', $signString, $config['salt'] ?? $config['app_secret']);
    }

    private function sha256Verify(array $data, array $config): bool
    {
        $sign = $data['sign'] ?? '';
        $computedSign = $this->sha256Sign($data, $config);

        return hash_equals($computedSign, $sign);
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
