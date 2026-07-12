<?php

namespace App\Apps\Cmsprohome\Controllers\Api;

use App\Apps\Cmsprohome\Services\LicenseService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LicenseApiController extends Controller
{
    protected LicenseService $licenseService;

    public function __construct(LicenseService $licenseService)
    {
        $this->licenseService = $licenseService;
    }

    /**
     * 查询域名授权状态
     *
     * 公开接口，无需认证，有频率限制（在路由中配置）
     */
    public function query(Request $request): JsonResponse
    {
        // 1. 参数验证
        $request->validate([
            'domain' => 'required|string|max:255',
        ]);

        // 2. 域名预处理
        $domain = trim($request->input('domain'));
        $domain = preg_replace('#^https?://#', '', $domain);  // 移除协议前缀
        $domain = rtrim($domain, '/');  // 移除尾部斜杠

        // 3. 域名格式校验（基本验证）
        if (!filter_var('http://' . $domain, FILTER_VALIDATE_DOMAIN)) {
            return response()->json([
                'code' => 400,
                'message' => '域名格式不正确',
                'data' => null,
            ], 400);
        }

        // 4. 提取主域名（自动过滤子域名，如 www.cmspro.cn → cmspro.cn）
        $originalDomain = $domain;
        $domain = $this->extractMainDomain($domain);

        // 5. 从数据库查询授权信息
        $license = $this->licenseService->queryByDomain($domain);

        // 6. 构建响应
        if ($license) {
            // 找到有效授权（日期字段统一格式化为 Y-m-d H:i:s）
            return response()->json([
                'code' => 0,
                'message' => 'success',
                'data' => [
                    'authorized' => true,
                    'domain' => $license->domain,
                    'license_type' => $license->license_type,
                    'customer_name' => $license->customer_name,
                    'authorized_at' => $license->authorized_at ? $license->authorized_at->format('Y-m-d H:i:s') : null,
                    'expires_at' => $license->expires_at ? $license->expires_at->format('Y-m-d H:i:s') : null,
                    'remark' => $license->remark,
                ],
            ]);
        }

        // 未找到有效授权
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'authorized' => false,
                'domain' => $originalDomain,
                'query_domain' => $domain,
                'message' => '该域名未获得授权',
            ],
        ]);
    }

    /**
     * 提取主域名（剥离子域名）
     *
     * 将子域名剥离为二级域名+顶级域名，
     * 例如：www.cmspro.cn → cmspro.cn, api.test.example.com → example.com
     *
     * @param string $domain 完整域名
     * @return string 主域名（二级域名 + 顶级域名）
     */
    private function extractMainDomain(string $domain): string
    {
        $parts = array_filter(explode('.', $domain), fn($p) => $p !== '');

        // 域名段数 <= 2 时直接返回（已经是主域名）
        if (count($parts) <= 2) {
            return $domain;
        }

        // 取最后两段作为主域名（适用于 .com / .cn / .net 等常见 TLD）
        $tld = array_pop($parts);
        $sld = array_pop($parts);

        return $sld . '.' . $tld;
    }
}
