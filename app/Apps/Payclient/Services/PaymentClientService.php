<?php

namespace App\Apps\Payclient\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentClientService
{
    public function __construct(
        private ConfigService $configService,
    ) {}

    public function generateSignature(array $params, string $secret): string
    {
        unset($params['sign']);

        $flattened = $this->flattenParams($params);

        ksort($flattened);

        $signString = http_build_query($flattened) . '&key=' . $secret;

        return hash_hmac('sha256', $signString, $secret);
    }

    public function signedRequest(string $method, string $uri, array $params = []): array
    {
        $credentials = $this->configService->getCredentials();

        if (empty($credentials['app_id']) || empty($credentials['app_secret'])) {
            return [
                'success' => false,
                'data' => [],
                'message' => '未配置 app_id 或 app_secret',
            ];
        }

        $params['app_id'] = $credentials['app_id'];
        $params['nonce'] = bin2hex(random_bytes(16));
        $params['timestamp'] = (string) time();

        $params['sign'] = $this->generateSignature($params, $credentials['app_secret']);

        return $this->sendRequest($method, $uri, $params);
    }

    public function publicRequest(string $method, string $uri, array $params = []): array
    {
        return $this->sendRequest($method, $uri, $params);
    }

    public function submitApplication(array $data): array
    {
        return $this->publicRequest('POST', '/api/payment/v1/project/apply', $data);
    }

    public function queryApplicationStatus(string $applyKey): array
    {
        return $this->publicRequest('GET', '/api/payment/v1/project/status', ['apply_key' => $applyKey]);
    }

    public function retrieveCredentials(string $applyKey, string $applySecret): array
    {
        return $this->publicRequest('GET', '/api/payment/v1/project/credentials', [
            'apply_key' => $applyKey,
            'apply_secret' => $applySecret,
        ]);
    }

    public function getEnabledChannels(): array
    {
        return $this->publicRequest('GET', '/api/payment/v1/project/enabled-channels');
    }

    public function createOrder(array $data): array
    {
        return $this->signedRequest('POST', '/api/payment/v1/pay/create', $data);
    }

    public function queryOrder(string $outTradeNo): array
    {
        return $this->signedRequest('GET', '/api/payment/v1/pay/query', ['out_trade_no' => $outTradeNo]);
    }

    public function closeOrder(string $outTradeNo): array
    {
        return $this->signedRequest('POST', '/api/payment/v1/pay/close', ['out_trade_no' => $outTradeNo]);
    }

    public function createRefund(array $data): array
    {
        return $this->signedRequest('POST', '/api/payment/v1/refund/create', $data);
    }

    public function queryRefund(string $outRefundNo): array
    {
        return $this->signedRequest('GET', '/api/payment/v1/refund/query', ['out_refund_no' => $outRefundNo]);
    }

    public function getSettlementBalance(): array
    {
        return $this->signedRequest('GET', '/api/payment/v1/settlement/balance');
    }

    public function createWithdrawal(float $amount): array
    {
        return $this->signedRequest('POST', '/api/payment/v1/settlement/withdraw', ['amount' => $amount]);
    }

    public function getWithdrawals(array $params = []): array
    {
        return $this->signedRequest('GET', '/api/payment/v1/settlement/withdrawals', $params);
    }

    public function getBankInfo(): array
    {
        return $this->signedRequest('GET', '/api/payment/v1/settlement/bank-info');
    }

    public function saveBankInfo(array $data): array
    {
        return $this->signedRequest('POST', '/api/payment/v1/settlement/bank-info', $data);
    }

    private function sendRequest(string $method, string $uri, array $params = []): array
    {
        $url = $this->configService->getServerUrl() . $uri;
        $timeout = config('apps.payclient.timeout', 30);

        Log::info('PayClient: 发起HTTP请求', [
            'method' => $method,
            'uri' => $uri,
            'full_url' => $url,
            'params_keys' => array_keys($params),
            'timeout' => $timeout,
            'sensitive_params_redacted' => true,
        ]);

        try {
            $http = Http::timeout($timeout);

            if (strtoupper($method) === 'GET') {
                $response = $http->get($url, $params);
            } else {
                $response = $http->post($url, $params);
            }

            $result = $response->json();

            Log::info('PayClient: HTTP响应', [
                'method' => $method,
                'uri' => $uri,
                'http_status' => $response->status(),
                'response_code' => $result['code'] ?? null,
                'response_message' => $result['message'] ?? '',
                'has_data' => isset($result['data']) && !empty($result['data']),
                'data_keys' => is_array($result['data'] ?? null) ? array_keys($result['data']) : [],
                'successful' => $response->successful(),
            ]);

            if ($response->successful() && ($result['code'] ?? 0) === 0) {
                return [
                    'success' => true,
                    'data' => $result['data'] ?? [],
                    'message' => $result['message'] ?? 'success',
                ];
            }

            Log::warning('PayClient: HTTP请求返回非成功状态', [
                'uri' => $uri,
                'http_status' => $response->status(),
                'response_code' => $result['code'] ?? null,
                'response_message' => $result['message'] ?? '',
            ]);

            return [
                'success' => false,
                'data' => $result['data'] ?? [],
                'message' => $result['message'] ?? '请求失败',
            ];
        } catch (\Throwable $e) {
            Log::error('PayClient: 请求异常', [
                'method' => $method,
                'uri' => $uri,
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            return [
                'success' => false,
                'data' => [],
                'message' => '请求异常：' . $e->getMessage(),
            ];
        }
    }

    private function flattenParams(array $params, string $prefix = ''): array
    {
        $result = [];

        foreach ($params as $key => $value) {
            $fullKey = $prefix === '' ? $key : "{$prefix}.{$key}";

            if (is_array($value)) {
                $result = array_merge($result, $this->flattenParams($value, $fullKey));
            } else {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }
}
