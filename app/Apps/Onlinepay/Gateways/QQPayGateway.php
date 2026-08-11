<?php

namespace App\Apps\Onlinepay\Gateways;

use GuzzleHttp\Client;

class QQPayGateway extends AbstractGateway
{
    public function getChannelCode(): string
    {
        return 'qqpay';
    }

    public function getChannelName(): string
    {
        return 'QQ支付';
    }

    public function createOrder(array $params, array $config): array
    {
        try {
            $amountInFen = (int) bcmul((string) $params['amount'], '100', 0);

            $requestData = [
                'appid' => $config['app_id'],
                'mch_id' => $config['mch_id'],
                'nonce_str' => $this->generateNonceStr(),
                'body' => $params['subject'] ?? $params['order_no'],
                'out_trade_no' => $params['order_no'],
                'total_fee' => $amountInFen,
                'spbill_create_ip' => $params['client_ip'] ?? '127.0.0.1',
                'notify_url' => $params['notify_url'] ?? '',
                'trade_type' => $params['pay_method'] ?? 'NATIVE',
            ];

            $requestData['sign'] = $this->md5Sign($requestData, $config);

            $apiUrl = 'https://qpay.qq.com/cgi-bin/pay/qpay_unified_order.cgi';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['body' => $this->arrayToXml($requestData)]);

            $result = $this->xmlToArray($response->getBody()->getContents());

            if (($result['return_code'] ?? '') === 'SUCCESS' && ($result['result_code'] ?? '') === 'SUCCESS') {
                return [
                    'success' => true,
                    'channel_order_no' => '',
                    'pay_url' => $result['code_url'] ?? $result['pay_url'] ?? '',
                    'qr_code' => $result['code_url'] ?? '',
                    'error' => '',
                ];
            }

            return [
                'success' => false,
                'channel_order_no' => '',
                'pay_url' => '',
                'qr_code' => '',
                'error' => $result['err_code_des'] ?? $result['return_msg'] ?? '下单失败',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_order_no' => '', 'pay_url' => '', 'qr_code' => '', 'error' => $e->getMessage()];
        }
    }

    public function queryOrder(string $orderNo, array $config): array
    {
        try {
            $requestData = [
                'appid' => $config['app_id'],
                'mch_id' => $config['mch_id'],
                'out_trade_no' => $orderNo,
                'nonce_str' => $this->generateNonceStr(),
            ];

            $requestData['sign'] = $this->md5Sign($requestData, $config);

            $apiUrl = 'https://qpay.qq.com/cgi-bin/pay/qpay_order_query.cgi';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['body' => $this->arrayToXml($requestData)]);

            $result = $this->xmlToArray($response->getBody()->getContents());

            $statusMap = [
                'NOTPAY' => 'pending',
                'SUCCESS' => 'paid',
                'CLOSED' => 'closed',
                'REFUND' => 'refunded',
                'PAYERROR' => 'closed',
            ];

            $status = $statusMap[$result['trade_state'] ?? ''] ?? 'pending';

            return [
                'success' => true,
                'status' => $status,
                'channel_order_no' => $result['transaction_id'] ?? '',
                'real_amount' => isset($result['total_fee'])
                    ? bcdiv((string) $result['total_fee'], '100', 2)
                    : null,
                'paid_at' => $result['time_end'] ?? null,
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'status' => 'pending', 'real_amount' => null, 'paid_at' => null, 'error' => $e->getMessage()];
        }
    }

    public function refund(array $params, array $config): array
    {
        try {
            $refundFee = (int) bcmul((string) $params['refund_amount'], '100', 0);
            $totalFee = (int) bcmul((string) $params['total_amount'], '100', 0);

            $requestData = [
                'appid' => $config['app_id'],
                'mch_id' => $config['mch_id'],
                'nonce_str' => $this->generateNonceStr(),
                'out_trade_no' => $params['order_no'],
                'out_refund_no' => $params['refund_no'],
                'refund_fee' => $refundFee,
                'op_user_id' => $config['mch_id'],
                'op_user_passwd' => md5($config['op_user_passwd'] ?? ''),
            ];

            $requestData['sign'] = $this->md5Sign($requestData, $config);

            $apiUrl = 'https://qpay.qq.com/cgi-bin/pay/qpay_refund.cgi';

            $client = $this->buildClient();
            $response = $client->post($apiUrl, ['body' => $this->arrayToXml($requestData)]);

            $result = $this->xmlToArray($response->getBody()->getContents());

            return [
                'success' => ($result['result_code'] ?? '') === 'SUCCESS',
                'channel_refund_no' => $result['refund_id'] ?? '',
                'refund_status' => ($result['result_code'] ?? '') === 'SUCCESS' ? 'processing' : 'failed',
                'error' => ($result['result_code'] ?? '') !== 'SUCCESS'
                    ? ($result['err_code_des'] ?? '退款失败')
                    : '',
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'channel_refund_no' => '', 'error' => $e->getMessage()];
        }
    }

    public function handleNotify(string $body, array $headers, array $config): array
    {
        try {
            $data = $this->xmlToArray($body);

            if (! $this->md5Verify($data, $config)) {
                return $this->notifyFail('签名验证失败');
            }

            $statusMap = [
                'SUCCESS' => 'paid',
                'CLOSED' => 'closed',
                'REFUND' => 'refunded',
            ];

            $tradeState = $data['trade_state'] ?? '';

            return [
                'success' => true,
                'order_no' => $data['out_trade_no'] ?? '',
                'channel_order_no' => $data['transaction_id'] ?? '',
                'status' => $statusMap[$tradeState] ?? 'pending',
                'real_amount' => isset($data['total_fee'])
                    ? bcdiv((string) $data['total_fee'], '100', 2)
                    : null,
                'paid_at' => $data['time_end'] ?? null,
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

    private function generateNonceStr(int $length = 32): string
    {
        $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $str = '';
        for ($i = 0; $i < $length; $i++) {
            $str .= $chars[mt_rand(0, strlen($chars) - 1)];
        }

        return $str;
    }

    private function md5Sign(array $data, array $config): string
    {
        unset($data['sign']);

        ksort($data);

        $signString = '';
        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $signString .= "{$key}={$value}&";
            }
        }
        $signString .= 'key='.$config['api_key'];

        return strtoupper(md5($signString));
    }

    private function md5Verify(array $data, array $config): bool
    {
        $sign = $data['sign'] ?? '';
        $computedSign = $this->md5Sign($data, $config);

        return hash_equals($computedSign, $sign);
    }

    private function arrayToXml(array $data): string
    {
        $xml = '<xml>';
        foreach ($data as $key => $value) {
            $safeKey = htmlspecialchars((string) $key, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $safeValue = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "<{$safeKey}><![CDATA[{$safeValue}]]></{$safeKey}>";
        }
        $xml .= '</xml>';

        return $xml;
    }

    private function xmlToArray(string $xml): array
    {
        $previousLibxmlSetting = libxml_disable_entity_loader(true);
        $result = json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
        libxml_disable_entity_loader($previousLibxmlSetting);

        return $result ?: [];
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
