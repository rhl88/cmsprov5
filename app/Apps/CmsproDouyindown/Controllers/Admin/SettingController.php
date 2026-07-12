<?php

namespace App\Apps\CmsproDouyindown\Controllers\Admin;

use App\Apps\CmsproDouyindown\Services\DouyinLoginService;
use App\Http\Controllers\Controller;

/**
 * 抖音下载应用设置页面控制器
 */
class SettingController extends Controller
{
    /**
     * 设置页面视图
     */
    public function index(DouyinLoginService $loginService)
    {
        $settings = $loginService->getSettings();
        $loginInfo = $loginService->getLoginInfo();

        return view('cmspro.douyindown::Admin.settings.index', [
            'settings' => $settings,
            'loginInfo' => $loginInfo,
        ]);
    }
}
