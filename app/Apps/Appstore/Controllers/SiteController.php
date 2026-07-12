<?php

namespace App\Apps\Appstore\Controllers;

use App\Apps\Appstore\Services\SiteService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    protected SiteService $service;

    public function __construct(SiteService $service)
    {
        $this->service = $service;
    }

    /**
     * 获取站点身份状态
     */
    public function status()
    {
        $siteKey = $this->service->getSiteKey();
        $domain = $this->service->getSiteDomain();

        return response()->json(ApiResponse::success([
            'registered' => !empty($siteKey),
            'domain' => $domain,
            'site_key' => $siteKey ? substr($siteKey, 0, 8) . '***' : '',
        ]));
    }

    /**
     * 注册站点
     */
    public function register()
    {
        $result = $this->service->registerSite();

        if ($result['success']) {
            return response()->json(ApiResponse::success([
                'site_key' => $result['site_key'],
            ], '站点注册成功，请将 site_key 写入 .env'));
        }

        return response()->json(ApiResponse::error(50009, $result['message']));
    }

    /**
     * 申请恢复
     */
    public function recover(Request $request)
    {
        $request->validate([
            'domain' => 'required|string|max:255',
        ]);

        $result = $this->service->recoverSite($request->input('domain'));

        if ($result['success']) {
            return response()->json(ApiResponse::success([
                'verify_token' => $result['verify_token'],
            ], '请在站点放置验证文件后提交验证'));
        }

        return response()->json(ApiResponse::error(50009, $result['message']));
    }

    /**
     * 域名验证
     */
    public function verify(Request $request)
    {
        $request->validate([
            'domain' => 'required|string|max:255',
            'token' => 'required|string|max:128',
        ]);

        $result = $this->service->verifySite($request->input('domain'), $request->input('token'));

        if ($result['success']) {
            return response()->json(ApiResponse::success([
                'site_key' => $result['site_key'],
                'apps' => $result['apps'],
            ], '域名验证成功'));
        }

        return response()->json(ApiResponse::error(50009, $result['message']));
    }
}
