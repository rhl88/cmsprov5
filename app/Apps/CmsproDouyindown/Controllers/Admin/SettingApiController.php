<?php

namespace App\Apps\CmsproDouyindown\Controllers\Admin;

use App\Apps\CmsproDouyindown\Services\DouyinLoginService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;

/**
 * 抖音下载应用设置 API 控制器
 */
class SettingApiController extends Controller
{
    public function __construct(
        protected DouyinLoginService $loginService
    ) {}

    /**
     * 获取设置
     */
    public function getSettings(): \Illuminate\Http\JsonResponse
    {
        $settings = $this->loginService->getSettings();
        $loginInfo = $this->loginService->getLoginInfo();

        return response()->json(ApiResponse::success([
            'settings' => $settings,
            'login_info' => $loginInfo,
        ]));
    }

    /**
     * 保存设置
     */
    public function saveSettings(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'crawl_max_videos' => 'nullable|integer|min:1|max:200',
            'direct_url_expire' => 'nullable|integer|min:1|max:168',
            'crawl_interval' => 'nullable|integer|min:1|max:3600',
            'auto_resolve_on_crawl' => 'nullable|in:0,1,true,false',
            'download_path' => 'nullable|string|max:500',
        ]);

        $this->loginService->saveSettings($validated);

        return response()->json(ApiResponse::success(null, '设置保存成功'));
    }

    /**
     * 获取登录状态
     */
    public function getLoginStatus(): \Illuminate\Http\JsonResponse
    {
        $info = $this->loginService->getLoginInfo();

        return response()->json(ApiResponse::success($info));
    }

    /**
     * 发起扫码登录
     */
    public function startScanLogin(): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->loginService->startScanLogin();

            return response()->json(ApiResponse::success([
                'session_token' => $result['session_token'],
                'qrcode' => $result['qrcode'],
                'message' => '扫码登录已发起，请使用抖音 App 扫描二维码',
            ]));
        } catch (\Throwable $e) {
            return response()->json(
                ApiResponse::error(50000, '发起扫码登录失败：' . $e->getMessage()),
                500
            );
        }
    }

    /**
     * 查询扫码状态
     */
    public function getScanStatus(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate(['session_token' => 'required|string|size:32']);

        $status = $this->loginService->getScanStatus($request->input('session_token'));

        return response()->json(ApiResponse::success($status));
    }

    /**
     * 手动设置 Cookie
     */
    public function setManualCookie(Request $request): \Illuminate\Http\JsonResponse
    {
        $validated = $request->validate([
            'cookie_string' => 'required|string|min:10',
        ]);

        $result = $this->loginService->setManualCookies($validated['cookie_string']);

        if ($result['success']) {
            return response()->json(ApiResponse::success([
                'cookie_count' => $result['cookie_count'],
            ], $result['message']));
        }

        return response()->json(
            ApiResponse::error(40000, $result['message']),
            400
        );
    }

    /**
     * 清除 Cookie
     */
    public function clearCookie(): \Illuminate\Http\JsonResponse
    {
        $this->loginService->clearCookies();

        return response()->json(ApiResponse::success(null, 'Cookie 已清除'));
    }

    /**
     * 启动 Chrome 网页登录
     * 在用户桌面启动 Chrome 浏览器并导航到抖音登录页，用户手动输入账号密码登录
     */
    public function startChromeLogin(): \Illuminate\Http\JsonResponse
    {
        try {
            $result = $this->loginService->startChromeLogin();

            return response()->json(ApiResponse::success([
                'session_token' => $result['session_token'],
                'message' => 'Chrome 已启动，请在弹出的浏览器中手动登录抖音',
            ]));
        } catch (\Throwable $e) {
            return response()->json(
                ApiResponse::error(50000, '启动 Chrome 登录失败：' . $e->getMessage()),
                500
            );
        }
    }

    /**
     * 保存 Chrome 登录状态
     * 读取当前 Chrome 浏览器中的 Cookie 和登录信息并保存
     */
    public function saveChromeLoginState(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate(['session_token' => 'required|string']);

        try {
            $result = $this->loginService->saveChromeLoginState($request->input('session_token'));

            if ($result['success']) {
                return response()->json(ApiResponse::success([
                    'cookie_count' => $result['cookie_count'] ?? 0,
                    'nickname' => $result['nickname'] ?? '',
                ], $result['message']));
            }

            return response()->json(
                ApiResponse::error(40000, $result['message']),
                400
            );
        } catch (\Throwable $e) {
            return response()->json(
                ApiResponse::error(50000, '保存登录状态失败：' . $e->getMessage()),
                500
            );
        }
    }
}
