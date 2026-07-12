<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AppMarketService
{
    protected function getApiUrl(): string
    {
        return rtrim(config('apps.market.api_url'), '/');
    }

    protected function getApiKey(): string
    {
        return config('apps.market.api_key', '');
    }

    protected function getCacheTtl(): int
    {
        return config('apps.market.cache_ttl', 3600);
    }

    // 核心：给请求加上关闭 SSL 验证的方法
    protected function httpClient()
    {
        return Http::withHeaders($this->getHeaders())
            ->withOptions([
                // 关闭 SSL 证书验证（本地调试用，生产环境请删除这两行）
                'verify' => false,
            ]);
    }

    public function getApps(array $params = []): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = 'market_apps_' . md5(json_encode($params));

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($params) {
                $response = $this->httpClient()->get($this->getApiUrl() . '/api/market/apps', $params);

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                return ApiResponse::error(50012, '应用市场服务不可用1');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            Log::error('应用市场请求失败', ['error' => $e->getMessage()]);

            return ApiResponse::error(50012, '应用市场服务不可用2');
        }
    }

    public function getAppDetail(string $appId): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = "market_app_detail_{$appId}";

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($appId) {
                $response = $this->httpClient()->get($this->getApiUrl() . "/api/market/apps/{$appId}");

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                return ApiResponse::error(50006, '应用不存在');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            Log::error('应用市场请求失败', ['error' => $e->getMessage()]);

            return ApiResponse::error(50012, '应用市场服务不可用3');
        }
    }

    public function downloadPackage(string $appId, string $version): string
    {
        $packagePath = config('apps.package_path');
        if (!\Illuminate\Support\Facades\File::isDirectory($packagePath)) {
            \Illuminate\Support\Facades\File::makeDirectory($packagePath, 0755, true);
        }

        $zipPath = "{$packagePath}/{$appId}-{$version}.zip";

        try {
            $apiUrl = $this->getApiUrl() . "/api/market/apps/{$appId}/download";
            Log::info('应用市场：请求下载应用包', [
                'app_id' => $appId,
                'version' => $version,
                'url' => $apiUrl,
            ]);

            $postData = [];
            if ($version && $version !== 'latest') {
                $postData['version'] = $version;
            }

            $response = $this->httpClient()->post($apiUrl, $postData);

            if (!$response->successful()) {
                $status = $response->status();
                $body = $response->body();
                Log::error('应用市场：下载接口返回错误', [
                    'app_id' => $appId,
                    'status' => $status,
                    'body' => mb_substr($body, 0, 500),
                ]);

                $json = $response->json();
                $errMsg = $json['message'] ?? $json['msg'] ?? null;
                throw new \RuntimeException($errMsg ?: "市场接口返回HTTP {$status}");
            }

            $contentType = $response->header('Content-Type');

            if ($contentType && str_contains($contentType, 'application/zip')) {
                \Illuminate\Support\Facades\File::put($zipPath, $response->body());
                return $zipPath;
            }

            $json = $response->json();

            if (isset($json['code']) && $json['code'] !== 0) {
                $errMsg = $json['message'] ?? '未知错误';
                Log::error('应用市场：下载接口返回业务错误', [
                    'app_id' => $appId,
                    'code' => $json['code'],
                    'message' => $errMsg,
                ]);
                throw new \RuntimeException($errMsg);
            }

            $downloadUrl = $json['data']['download_url'] ?? $json['download_url'] ?? null;

            if ($downloadUrl) {
                $fileResponse = $this->httpClient()->get($downloadUrl);
                if (!$fileResponse->successful()) {
                    throw new \RuntimeException('下载链接请求失败：HTTP ' . $fileResponse->status());
                }
                \Illuminate\Support\Facades\File::put($zipPath, $fileResponse->body());
                return $zipPath;
            }

            Log::error('应用市场：响应中无下载链接', [
                'app_id' => $appId,
                'content_type' => $contentType,
                'response_keys' => array_keys($json ?? []),
                'data_keys' => array_keys($json['data'] ?? []),
            ]);
            throw new \RuntimeException('市场接口未返回应用包下载地址');
        } catch (\Throwable $e) {
            Log::error('应用包下载失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            throw new \RuntimeException('应用下载失败：' . $e->getMessage());
        }
    }

    public function checkAppUpdate(string $appId, string $currentVersion): ?array
    {
        if (!config('apps.market.enabled')) {
            return null;
        }

        try {
            $cacheKey = "market_app_update_{$appId}_{$currentVersion}";

            return Cache::remember($cacheKey, $this->getCacheTtl(), function () use ($appId, $currentVersion) {
                $response = $this->httpClient()->get($this->getApiUrl() . "/api/market/apps/{$appId}/versions");

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                $data = $json['data'] ?? [];

                if (empty($data) || !isset($data[0])) {
                    return null;
                }

                $latest = $data[0];

                if (version_compare($latest['version'], $currentVersion, '<=')) {
                    return null;
                }

                return [
                    'version' => $latest['version'],
                    'changelog' => $latest['changelog'] ?? null,
                ];
            });
        } catch (\Throwable) {
            return null;
        }
    }

    public function getCategories(): array
    {
        if (!config('apps.market.enabled')) {
            return ApiResponse::error(50012, '应用市场未启用');
        }

        try {
            $cacheKey = 'market_categories';

            $data = Cache::remember($cacheKey, $this->getCacheTtl(), function () {
                $response = $this->httpClient()->get($this->getApiUrl() . '/api/market/categories');

                if (!$response->successful()) {
                    return null;
                }

                $json = $response->json();
                return $json['data'] ?? null;
            });

            if ($data === null) {
                return ApiResponse::error(50012, '应用市场服务不可用4');
            }

            return ApiResponse::success($data);
        } catch (\Throwable $e) {
            return ApiResponse::error(50012, '应用市场服务不可用5');
        }
    }

    protected function getHeaders(): array
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->getApiKey()) {
            $headers['Authorization'] = 'Bearer ' . $this->getApiKey();
        }

        return $headers;
    }
}