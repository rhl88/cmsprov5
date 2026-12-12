<?php

namespace App\Apps\Versionmgr\Controllers;

use App\Apps\Versionmgr\Services\VersionCheckService;
use App\Http\Controllers\Controller;

/**
 * 版本管理 · 移动端页面
 *
 * 页面只负责渲染移动端外壳，数据与操作复用应用现有 /api/* 接口，
 * 不修改框架代码、不新增数据表。
 */
class MobileController extends Controller
{
    protected VersionCheckService $versionCheckService;

    public function __construct(VersionCheckService $versionCheckService)
    {
        $this->versionCheckService = $versionCheckService;
    }

    /**
     * 版本总览
     */
    public function index()
    {
        $currentResult = $this->versionCheckService->getCurrentVersion();

        return view('versionmgr::mobile.dashboard', [
            'currentVersion' => $currentResult['data'] ?? [],
        ]);
    }

    /**
     * 升级包管理
     */
    public function packages()
    {
        $current = \App\Apps\Versionmgr\Models\SystemVersion::getCurrentVersion();

        return view('versionmgr::mobile.packages', [
            'currentVersion' => $current ? $current->version : '',
        ]);
    }

    /**
     * 升级历史
     */
    public function history()
    {
        return view('versionmgr::mobile.history');
    }

    /**
     * 版本修复（移动端仅提供检查与桌面端入口，差异勾选与执行留在桌面端）
     */
    public function repair()
    {
        $current = \App\Apps\Versionmgr\Models\SystemVersion::getCurrentVersion();

        return view('versionmgr::mobile.repair', [
            'currentVersion' => $current ? $current->version : '',
            'currentBuild' => $current ? $current->build : '',
        ]);
    }
}
