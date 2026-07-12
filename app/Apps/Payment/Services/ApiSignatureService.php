<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayProjectApiKey;
use Illuminate\Support\Facades\Cache;

class ApiSignatureService
{
    public function __construct(
        private EncryptionService $encryptionService,
    ) {}

    public function verify(array $params, ?string $headerSign = null): array
    {
        $sign = $params['sign'] ?? $headerSign;

        if (empty($sign)) {
            return $this->fail('签名参数缺失');
        }

        $appId = $params['app_id'] ?? null;
        $nonce = $params['nonce'] ?? null;
        $timestamp = $params['timestamp'] ?? null;

        if (empty($appId) || empty($nonce) || empty($timestamp)) {
            return $this->fail('必要参数缺失：app_id、nonce、timestamp');
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return $this->fail('请求已过期');
        }

        $nonceKey = "payment:nonce:{$appId}:{$nonce}";
        if (Cache::has($nonceKey)) {
            return $this->fail('重复请求');
        }
        Cache::put($nonceKey, 1, 600);

        $apiKey = PayProjectApiKey::where('api_key', $appId)
            ->where('status', 1)
            ->first();

        if (!$apiKey) {
            return $this->fail('无效的 app_id');
        }

        if ($apiKey->expired_at && $apiKey->expired_at->isPast()) {
            return $this->fail('API密钥已过期');
        }

        $project = $apiKey->project;

        if (!$project || $project->status !== 1) {
            return $this->fail('项目未启用');
        }

        $secret = $this->encryptionService->decryptString($apiKey->api_secret);

        $computedSign = $this->computeSignature($params, $secret);

        if (!hash_equals($computedSign, $sign)) {
            return $this->fail('签名验证失败');
        }

        $apiKey->update(['last_used_at' => now()]);

        return [
            'valid' => true,
            'error' => null,
            'api_key' => $apiKey,
            'project' => $project,
        ];
    }

    public function computeSignature(array $params, string $secret): string
    {
        unset($params['sign']);

        $flattened = $this->flattenParams($params);

        ksort($flattened);

        $signString = http_build_query($flattened) . '&key=' . $secret;

        return hash_hmac('sha256', $signString, $secret);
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

    private function fail(string $error): array
    {
        return [
            'valid' => false,
            'error' => $error,
            'api_key' => null,
            'project' => null,
        ];
    }
}
