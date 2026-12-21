<?php

namespace App\Apps\Versionmgr\Controllers;

use App\Apps\Versionmgr\Services\SelfUpgradeService;
use App\Apps\Versionmgr\Services\UpgradeService;
use App\Apps\Versionmgr\Services\VersionCheckService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class VersionController extends Controller
{
    protected VersionCheckService $versionCheckService;

    protected UpgradeService $upgradeService;

    protected SelfUpgradeService $selfUpgradeService;

    public function __construct(
        VersionCheckService $versionCheckService,
        UpgradeService $upgradeService,
        SelfUpgradeService $selfUpgradeService
    ) {
        $this->versionCheckService = $versionCheckService;
        $this->upgradeService = $upgradeService;
        $this->selfUpgradeService = $selfUpgradeService;
    }

    public function current()
    {
        return response()->json($this->versionCheckService->getCurrentVersion());
    }

    public function check()
    {
        return response()->json($this->versionCheckService->checkUpdate());
    }

    public function skip(Request $request)
    {
        $request->validate([
            'version' => 'required|string',
            'build' => 'required|string',
        ]);

        return response()->json(
            $this->versionCheckService->skipVersion($request->version, $request->build)
        );
    }

    public function upgrade(Request $request)
    {
        $targetVersion = $request->input('target_version', '');
        // force=1 时强制清除残留的升级锁与卡死的任务记录后重新发起升级
        $force = $request->boolean('force');

        return response()->json($this->upgradeService->startUpgrade($targetVersion, $force));
    }

    public function upgradeStatus()
    {
        return response()->json($this->upgradeService->getUpgradeStatus());
    }

    /**
     * 升级版本管理应用自身（不跳转应用管理，直接调用系统应用升级能力）
     */
    public function selfUpgrade()
    {
        return response()->json($this->selfUpgradeService->upgradeSelf());
    }

    public function rollback()
    {
        return response()->json($this->upgradeService->rollback());
    }

    public function upgradePath(Request $request)
    {
        $target = $request->input('target', '');

        return response()->json(
            $this->versionCheckService->getUpgradePathDetail($target)
        );
    }
}
