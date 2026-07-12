<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppBackupService;
use App\Services\AppInstallerService;
use App\Services\AppManagerService;
use App\Services\AppMarketService;
use Illuminate\Http\Request;

class AppController extends Controller
{
    protected AppManagerService $managerService;

    protected AppInstallerService $installerService;

    protected AppMarketService $marketService;

    protected AppBackupService $backupService;

    public function __construct(
        AppManagerService $managerService,
        AppInstallerService $installerService,
        AppMarketService $marketService,
        AppBackupService $backupService
    ) {
        $this->managerService = $managerService;
        $this->installerService = $installerService;
        $this->marketService = $marketService;
        $this->backupService = $backupService;
    }

    public function index()
    {
        $result = $this->managerService->getInstalledApps();

        return response()->json($result);
    }

    public function available()
    {
        $result = $this->managerService->getAllAvailableApps();

        return response()->json($result);
    }

    public function show(string $appId)
    {
        $result = $this->managerService->getApp($appId);

        return response()->json($result);
    }

    public function upload(Request $request)
    {
        $request->validate([
            'package' => 'required|file|max:51200',
        ]);

        $file = $request->file('package');
        if (!$file || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .zip 格式的应用包'));
        }

        $targetAppId = $request->input('app_id');

        $result = $this->installerService->uploadAndInstall($file, $targetAppId);

        return response()->json($result);
    }

    public function install(string $appId)
    {
        $result = $this->installerService->installFromMarket($appId);

        return response()->json($result);
    }

    public function localInstall(string $appId)
    {
        $result = $this->installerService->installFromLocal($appId);

        return response()->json($result);
    }

    public function uninstall(string $appId)
    {
        $result = $this->installerService->uninstall($appId);

        return response()->json($result);
    }

    public function delete(string $appId)
    {
        $result = $this->installerService->deleteAppFiles($appId);

        return response()->json($result);
    }

    public function icon(string $appId)
    {
        $appsPath = app_path('Apps');
        if (is_dir($appsPath)) {
            $dirs = scandir($appsPath);
            foreach ($dirs as $dir) {
                if ($dir === '.' || $dir === '..') {
                    continue;
                }

                $manifestPath = $appsPath . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . 'manifest.json';
                if (! file_exists($manifestPath)) {
                    continue;
                }

                $manifest = json_decode(file_get_contents($manifestPath), true);
                if (($manifest['id'] ?? '') === $appId) {
                    $appDir = $appsPath . DIRECTORY_SEPARATOR . $dir;

                    $svgPath = $appDir . DIRECTORY_SEPARATOR . 'icon.svg';
                    if (file_exists($svgPath)) {
                        return response()->file($svgPath, [
                            'Content-Type' => 'image/svg+xml',
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }

                    $pngPath = $appDir . DIRECTORY_SEPARATOR . 'icon.png';
                    if (file_exists($pngPath)) {
                        return response()->file($pngPath, [
                            'Content-Type' => 'image/png',
                            'Cache-Control' => 'public, max-age=86400',
                        ]);
                    }
                    break;
                }
            }
        }

        abort(404);
    }

    public function enable(string $appId)
    {
        $result = $this->managerService->enableApp($appId);

        return response()->json($result);
    }

    public function disable(string $appId)
    {
        $result = $this->managerService->disableApp($appId);

        return response()->json($result);
    }

    public function upgrade(string $appId)
    {
        $result = $this->installerService->upgrade($appId);

        return response()->json($result);
    }

    public function export(string $appId)
    {
        $result = $this->installerService->export($appId);

        if (is_array($result)) {
            return response()->json($result);
        }

        $zipFilePath = $result;
        if (!file_exists($zipFilePath)) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50001, '导出包生成失败'));
        }

        return response()->download($zipFilePath, basename($zipFilePath), [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    public function checkUpdates()
    {
        $result = $this->managerService->checkUpdates();

        return response()->json($result);
    }

    public function getConfig(string $appId)
    {
        $result = $this->managerService->getAppConfig($appId);

        return response()->json($result);
    }

    public function saveConfig(Request $request, string $appId)
    {
        $result = $this->managerService->saveAppConfig($appId, $request->all());

        return response()->json($result);
    }

    public function marketApps(Request $request)
    {
        $result = $this->marketService->getApps($request->all());

        return response()->json($result);
    }

    public function marketAppDetail(string $appId)
    {
        $result = $this->marketService->getAppDetail($appId);

        return response()->json($result);
    }

    public function marketCategories()
    {
        $result = $this->marketService->getCategories();

        return response()->json($result);
    }

    public function marketInstall(string $appId)
    {
        try {
            $zipPath = $this->marketService->downloadPackage($appId, 'latest');
            $result = $this->installerService->installFromZip($zipPath);
        } catch (\Throwable $e) {
            $result = \App\Http\Responses\ApiResponse::error(50013, $e->getMessage());
        }

        return response()->json($result);
    }

    public function logs(Request $request)
    {
        $result = $this->managerService->getOperationLogs($request->all());

        return response()->json($result);
    }

    public function backupList(string $appId)
    {
        $result = $this->backupService->getBackupList($appId);

        return response()->json($result);
    }

    public function backupCreate(string $appId)
    {
        $result = $this->backupService->createBackup($appId);

        return response()->json($result);
    }

    public function backupRestore(int $backupId)
    {
        $result = $this->backupService->restoreBackup($backupId);

        return response()->json($result);
    }

    public function backupDelete(int $backupId)
    {
        $result = $this->backupService->deleteBackup($backupId);

        return response()->json($result);
    }

    public function backupDownload(int $backupId)
    {
        $filePath = $this->backupService->getBackupFilePath($backupId);
        if (! $filePath) {
            return response()->json(\App\Http\Responses\ApiResponse::error(50023, '备份文件不存在或已失效'));
        }

        $fileName = basename($filePath);

        return response()->download($filePath, $fileName, [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function backupImport(Request $request, string $appId)
    {
        $request->validate([
            'package' => 'required|file|max:512000',
        ]);

        $file = $request->file('package');
        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return response()->json(\App\Http\Responses\ApiResponse::error(40001, '仅支持 .zip 格式的备份包'));
        }

        $result = $this->backupService->importBackup($appId, $file);

        return response()->json($result);
    }
}
