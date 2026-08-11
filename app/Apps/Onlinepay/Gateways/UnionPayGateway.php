<?php

namespace App\Apps\Onlinepay\Gateways;

use GuzzleHttp\Client;

class UnionPayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'unionpay';
    }

    public function getChannelName(): string
    {
        return '银联支付';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $requestData = [
                'version' => '5.1.0',
                'encoding' => 'UTF-8',
                'signMethod' => '01',
                'txnType' => '01',
                'txnSubType' => '01',
                'bizType' => '000201',
                'channelType' => $params['channel_type'] ?? '07',
                'merId' => $config['mer_id'],
                'orderId' => $params['order_no'],
                'txnTime' => date('YmdHis'),
                'txnAmt' => $amountInFen,
                'currencyCode' => '156',
                'frontUrl' => $params['callback_url'] ?? '',
                'backUrl' => $params['notify_url'] ?? '',
            ];

            $requestData['signature'] = $this->sign($requestData, $config);
            $requestData['certId'] = $config['cert_id'] ?? '';

            $apiUrl = $this->getApiUrl($config).'/gateway/api/frontTransReq.do';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['form_params' => $requestData]);

            $result = $this->parseResponse($response->getBody()->getContents());

            return [
                'success' => true,
                'channel_order_no' => '',
                'pay_url' => $apiUrl.'?'.http_build_query($requestData),
                'qr_code' => '',
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $requestData = [
                'version' => '5.1.0',
                'encoding' => 'UTF-8',
                'signMethod' => '01',
                'txnType' => '00',
                'txnSubType' => '00',
                'bizType' => '000000',
                'merId' => $config['mer_id'],
                'orderId' => $orderNo,
                'txnTime' => date('YmdHis'),
            ];

            $requestData['signature'] = $this->sign($requestData, $config);
            $requestData['certId'] = $config['cert_id'] ?? '';

            $apiUrl = $this->getApiUrl($config).'/gateway/api/queryTransReq.do';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['form_params' => $requestData]);

            $result = $this->parseResponse($response->getBody()->getContents());

            $statusMap = [
                '00' => 'paid',
                '03' => 'pending',
                '04' => 'closed',
                '05' => 'refunded',
            ];

            $origRespCode = $result['origRespCode'] ?? $result['respCode'] ?? '';
            $status = $statusMap[$origRespCode] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'channel_order_no' => $result['queryId'] ?? '',
                'real_amount' => isset($result['txnAmt'])
                    ? bcdiv((string) $result['txnAmt'], '100', 2)
                    : null,
                'paid_at' => $result['txnTime'] ?? null,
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
                'version' => '5.1.0',
                'encoding' => 'UTF-8',
                'signMethod' => '01',
                'txnType' => '04',
                'txnSubType' => '00',
                'bizType' => '000201',
                'channelType' => '07',
                'merId' => $config['mer_id'],
                'orderId' => $params['refund_no'],
                'origQryId' => $params['channel_order_no'] ?? '',
                'txnTime' => date('YmdHis'),
                'txnAmt' => $refundAmount,
                'backUrl' => $params['notify_url'] ?? '',
            ];

            $requestData['signature'] = $this->sign($requestData, $config);
            $requestData['certId'] = $config['cert_id'] ?? '';

            $apiUrl = $this->getApiUrl($config).'/gateway/api/backTransReq.do';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['form_params' => $requestData]);

            $result = $this->parseResponse($response->getBody()->getContents());

            return [
                'success' => ($result['respCode'] ?? '') === '00',
                'channel_refund_no' => $result['queryId'] ?? '',
                'refund_status' => ($result['respCode'] ?? '') === '00' ? 'processing' : 'failed',
                'error' => ($result['respCode'] ?? '') !== '00'
                    ? ($result['respMsg'] ?? '退款失败')
                    : '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            parse_str($body, $data);

            if (! $this->verifySign($data, $config)) {
                return $this->notifyFail('签名验证失败');
            }

            $statusMap = [
                '00' => 'paid',
                '03' => 'pending',
                '04' => 'closed',
            ];

            $respCode = $data['respCode'] ?? '';

            return [
                'success' => true,
                'order_no' => $data['orderId'] ?? '',
                'channel_order_no' => $data['queryId'] ?? '',
                'status' => $statusMap[$respCode] ?? 'pending',
                'real_amount' => isset($data['txnAmt'])
                    ? bcdiv((string) $data['txnAmt'], '100', 2)
                    : null,
                'paid_at' => $data['txnTime'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return $this->notifyFail($e->getMessage());
        }
    }

    private function buildClient(): Client
    {
        return new Client([
            'timeout' => 30,
            'verify' => \App\Apps\Onlinepay\Services\SslConfigService::resolveVerify(),
        ]);
    }

    private function getApiUrl(array $config): string
    {
        return ($config['sandbox'] ?? false)
            ? 'https://gateway.test.95516.com'
            : 'https://gateway.95516.com';
    }

    private function sign(array $data, array $config): string
    {
        unset($data['signature'], $data['signMethod'], $data['certId']);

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

    private function verifySign(array $data, array $config): bool
    {
        $signature = base64_decode($data['signature'] ?? '');
        unset($data['signature'], $data['signMethod'], $data['certId']);

        ksort($data);

        $signString = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $signString .= "{$key}={$value}&";
            }
        }
        $signString = rtrim($signString, '&');

        $publicKey = openssl_pkey_get_public(file_get_contents($config['public_key_path']));
        $result = openssl_verify($signString, $signature, $publicKey, OPENSSL_ALGO_SHA256);
        openssl_free_key($publicKey);

        return $result === 1;
    }

    private function parseResponse(string $body): array
    {
        parse_str($body, $result);

        return $result;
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
