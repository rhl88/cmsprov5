<?php

namespace App\Apps\Cmsprohome\Controllers;

use App\Apps\Versionsvr\Models\SystemVersion;
use Illuminate\Routing\Controller;

class DownloadController extends Controller
{
    /**
     * 下载页面
     *
     * 展示最新版本信息、历史版本列表和升级补丁，
     * 数据来源于 Versionsvr 应用的 SystemVersion 模型。
     */
    public function index()
    {
        // 获取最新已发布版本
        $latestVersion = null;
        try {
            $latestVersion = SystemVersion::getLatestPublished();
        } catch (\Exception $e) {
            $latestVersion = null;
        }

        // 获取所有已发布版本（按版本号降序）
        $versions = collect();
        try {
            $versions = SystemVersion::where('status', 1)
                ->orderBy('to_version', 'desc')
                ->get();
        } catch (\Exception $e) {
            $versions = collect();
        }

        // 获取升级补丁列表（排除最新版本自身）
        $patches = $versions->filter(function ($version) {
            return $version->from_version !== $version->to_version;
        });

        return view('cmsprohome::download', compact('latestVersion', 'versions', 'patches'));
    }
}
