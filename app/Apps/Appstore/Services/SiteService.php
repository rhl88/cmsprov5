<?php

namespace App\Apps\Appstore\Services;

use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SiteService
{
    /**
     * 获取市场服务端基础 URL
     */
    protected function getServerUrl(): string
    {
        return rtrim(config('apps.market.api_url', 'https://v5.cmspro.cn'), '/');
    }

    /**
     * 获取当前站点 site_key
     */
    public function getSiteKey(): string
    {
        return env('CMSPRO_SITE_KEY', '');
    }

    /**
     * 获取当前站点域名
     */
    public function getSiteDomain(): string
    {
        return request()->getHost();
    }

    /**
     * 注册站点到市场服务端
     */
    public function registerSite(): array
    {
        $domain = $this->getSiteDomain();

        try {
            $response = Http::post($this->getServerUrl() . '/api/market/site/register', [
                'domain' => $domain,
            ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0 && !empty($result['data']['site_key'])) {
                return ['success' => true, 'site_key' => $result['data']['site_key']];
            }

            return ['success' => false, 'message' => $result['message'] ?? '注册失败'];
        } catch (\Throwable $e) {
            Log::error('站点注册失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 申请恢复站点身份
     */
    public function recoverSite(string $domain): array
    {
        try {
            $response = Http::post($this->getServerUrl() . '/api/market/site/recover', [
                'domain' => $domain,
            ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ['success' => true, 'verify_token' => $result['data']['verify_token'] ?? ''];
            }

            return ['success' => false, 'message' => $result['message'] ?? '恢复申请失败'];
        } catch (\Throwable $e) {
            Log::error('站点恢复申请失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 验证域名所有权
     */
    public function verifySite(string $domain, string $token): array
    {
        try {
            $response = Http::post($this->getServerUrl() . '/api/market/site/verify', [
                'domain' => $domain,
                'token' => $token,
            ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return [
                    'success' => true,
                    'site_key' => $result['data']['site_key'] ?? '',
                    'apps' => $result['data']['apps'] ?? [],
                ];
            }

            return ['success' => false, 'message' => $result['message'] ?? '验证失败'];
        } catch (\Throwable $e) {
            Log::error('站点验证失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 从市场服务端获取已购买应用列表
     */
    public function fetchPurchasedApps(string $siteKey): array
    {
        try {
            $response = Http::get($this->getServerUrl() . '/api/market/purchased', [
                'site_key' => $siteKey,
            ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ['success' => true, 'apps' => $result['data'] ?? []];
            }

            return ['success' => false, 'message' => $result['message'] ?? '获取失败'];
        } catch (\Throwable $e) {
            Log::error('获取已购买应用列表失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 在市场服务端创建购买支付订单
     */
    public function createPurchaseOnServer(array $data): array
    {
        try {
            $response = Http::post($this->getServerUrl() . '/api/market/purchase/create', array_merge(
                $data,
                ['site_key' => $this->getSiteKey()]
            ));

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ['success' => true, 'data' => $result['data'] ?? []];
            }

            return ['success' => false, 'message' => $result['message'] ?? '服务端创建订单失败'];
        } catch (\Throwable $e) {
            Log::error('服务端创建购买订单失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 查询服务端购买订单状态
     */
    public function queryPurchaseOnServer(string $outTradeNo): array
    {
        try {
            $response = Http::get($this->getServerUrl() . '/api/market/purchase/query', [
                'site_key' => $this->getSiteKey(),
                'out_trade_no' => $outTradeNo,
            ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return ['success' => true, 'data' => $result['data'] ?? []];
            }

            return ['success' => false, 'message' => $result['message'] ?? '查询失败'];
        } catch (\Throwable $e) {
            Log::error('查询服务端购买订单失败', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => '连接市场服务端失败'];
        }
    }

    /**
     * 上报购买记录到市场服务端
     */
    public function reportPurchase(array $purchaseData): array
    {
        try {
            $response = Http::post($this->getServerUrl() . '/api/market/purchase/report', array_merge(
                $purchaseData,
                ['site_key' => $this->getSiteKey()]
            ));

            $result = $response->json();

            return ['success' => ($result['code'] ?? -1) === 0];
        } catch (\Throwable $e) {
            Log::error('上报购买记录失败', ['error' => $e->getMessage()]);
            return ['success' => false];
        }
    }
}
