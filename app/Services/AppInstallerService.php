<?php

namespace App\Services;

use App\Enums\AppOperation;
use App\Enums\AppStatus;
use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use App\Models\AdminMenu;
use App\Models\AdminPermission;
use App\Models\AdminRoleMenu;
use App\Models\AdminRolePermission;
use App\Models\AppDependency;
use App\Models\AppModel;
use App\Models\AppOperationLog;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class AppInstallerService
{
    protected HookManager $hookManager;

    protected AppMarketService $marketService;

    public function __construct(HookManager $hookManager, AppMarketService $marketService)
    {
        $this->hookManager = $hookManager;
        $this->marketService = $marketService;
    }

    protected function resolveAppPath(AppModel $app): string
    {
        $path = $app->path;
        if (! str_starts_with($path, '/') && ! str_starts_with($path, '\\') && ! preg_match('/^[A-Za-z]:/', $path)) {
            return base_path($path);
        }

        return $path;
    }

    public function export(string $appId)
    {
        $app = AppModel::where('app_id', $appId)->first();
        $isInstalled = (bool) $app;

        // 已安装应用：从数据库记录获取路径和版本
        if ($isInstalled) {
            $appPath = $this->resolveAppPath($app);
            $version = $app->version;
        } else {
            // 未安装应用：扫描 app/Apps/ 目录，通过 manifest.id 匹配
            $appPath = null;
            $version = 'unknown';
            $appsBasePath = app_path('Apps');

            if (is_dir($appsBasePath)) {
                $dirs = scandir($appsBasePath);
                foreach ($dirs as $dir) {
                    if ($dir === '.' || $dir === '..') {
                        continue;
                    }
                    $candidatePath = $appsBasePath . DIRECTORY_SEPARATOR . $dir;
                    $manifestPath = $candidatePath . DIRECTORY_SEPARATOR . 'manifest.json';
                    if (! file_exists($manifestPath)) {
                        continue;
                    }
                    $manifest = json_decode(file_get_contents($manifestPath), true);
                    if (! empty($manifest['id']) && $manifest['id'] === $appId) {
                        $appPath = $candidatePath;
                        $version = $manifest['version'] ?? 'unknown';
                        break;
                    }
                }
            }

            if (! $appPath || ! File::isDirectory($appPath)) {
                return ApiResponse::error(50006, '应用不存在');
            }
        }

        if (! File::isDirectory($appPath)) {
            return ApiResponse::error(50001, '应用目录不存在');
        }

        $packagePath = config('apps.package_path');
        if (! File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $zipFileName = $appId.'-'.$version.'.zip';
        $zipFilePath = $packagePath.'/'.$zipFileName;

        $zip = new ZipArchive;
        if ($zip->open($zipFilePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return ApiResponse::error(50001, '无法创建导出包');
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        $appPathReal = realpath($appPath);

        // 读取导出排除配置（.exportignore），一行一个路径前缀模式，# 开头为注释
        $excludePatterns = [];
        $exportIgnorePath = $appPathReal . '/.exportignore';
        if (file_exists($exportIgnorePath)) {
            $lines = file($exportIgnorePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $excludePatterns[] = $line;
            }
        }

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($appPathReal) + 1);
            // 标准化路径分隔符：Windows 下 getRealPath 返回反斜杠，ZIP 规范要求正斜杠
            $relativePath = str_replace('\\', '/', $relativePath);

            // 匹配排除配置，跳过不应打包的文件
            foreach ($excludePatterns as $pattern) {
                // 目录模式（以 / 结尾）：匹配路径中任意位置的同名目录
                if (str_ends_with($pattern, '/')) {
                    $dirName = rtrim($pattern, '/');
                    if (str_starts_with($relativePath, $dirName . '/') || str_contains($relativePath, '/' . $dirName . '/')) {
                        continue 2;
                    }
                } else {
                    // 文件模式：匹配精确文件名
                    if ($relativePath === $pattern || str_ends_with($relativePath, '/' . $pattern)) {
                        continue 2;
                    }
                }
            }

            $zip->addFile($filePath, $relativePath);
        }

        $zip->close();

        // 仅已安装应用记录操作日志
        if ($isInstalled) {
            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::EXPORT->value,
                'version_from' => $version,
                'operator_id' => Auth::guard('admin')->id(),
                'result' => 1,
            ]);
        }

        return $zipFilePath;
    }

    public function uploadAndInstall(UploadedFile $file, ?string $targetAppId = null): array
    {
        $packagePath = config('apps.package_path');
        if (! File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $zipPath = $packagePath.'/'.$file->getClientOriginalName();
        $file->move($packagePath, $file->getClientOriginalName());

        try {
            $validation = $this->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $validation;
            }

            $manifest = $validation['data']['manifest'];

            if ($targetAppId && $manifest['id'] !== $targetAppId) {
                return ApiResponse::error(50002, "应用包不匹配：当前操作的是「{$targetAppId}」应用，但上传的包是「{$manifest['id']}」");
            }

            $existing = AppModel::where('app_id', $manifest['id'])->first();

            if ($existing) {
                $result = $this->executeUpgrade($existing, $zipPath, $manifest);
            } else {
                $result = $this->installFromZip($zipPath);
            }
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        }

        return $result;
    }

    public function installFromZip(string $zipPath): array
    {
        $validation = $this->validatePackage($zipPath);
        if ($validation['code'] !== 0) {
            return $validation;
        }

        $manifest = $validation['data']['manifest'];

        $existing = AppModel::where('app_id', $manifest['id'])->first();
        if ($existing) {
            return ApiResponse::error(50005, '应用已安装，请使用升级功能');
        }

        $requireCheck = $this->checkRequirements($manifest);
        if ($requireCheck !== null) {
            return $requireCheck;
        }

        $depCheck = $this->checkDependencies($manifest);
        if ($depCheck !== null) {
            return $depCheck;
        }

        $routeConflictCheck = $this->checkHomeRoutesConflict($manifest);
        if ($routeConflictCheck !== null) {
            return $routeConflictCheck;
        }

        return $this->executeInstall($zipPath, $manifest);
    }

    public function installFromMarket(string $appId): array
    {
        $marketService = app(AppMarketService::class);
        $zipPath = $marketService->downloadPackage($appId, 'latest');

        try {
            $result = $this->installFromZip($zipPath);
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        }

        return $result;
    }

    public function installFromLocal(string $appId): array
    {
        $appPath = config('apps.path') . '/' . app_id_to_class_name($appId);

        if (! File::isDirectory($appPath)) {
            return ApiResponse::error(50006, '应用目录不存在：' . app_id_to_class_name($appId));
        }

        $manifestPath = $appPath . '/manifest.json';
        if (! File::exists($manifestPath)) {
            return ApiResponse::error(50002, '应用缺少 manifest.json 文件');
        }

        $manifest = json_decode(file_get_contents($manifestPath), true);
        if (! $manifest || ! is_array($manifest)) {
            return ApiResponse::error(50002, 'manifest.json 格式错误');
        }

        $manifestValidation = $this->validateManifest($manifest);
        if ($manifestValidation !== null) {
            return $manifestValidation;
        }

        $existing = AppModel::where('app_id', $manifest['id'])->first();
        if ($existing) {
            return ApiResponse::error(50005, '应用已安装，请使用升级功能');
        }

        $requireCheck = $this->checkRequirements($manifest);
        if ($requireCheck !== null) {
            return $requireCheck;
        }

        $depCheck = $this->checkDependencies($manifest);
        if ($depCheck !== null) {
            return $depCheck;
        }

        $routeConflictCheck = $this->checkHomeRoutesConflict($manifest);
        if ($routeConflictCheck !== null) {
            return $routeConflictCheck;
        }

        return $this->executeLocalInstall($appPath, $manifest);
    }

    public function uninstall(string $appId): array
    {
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装');
        }

        if ($app->status === AppStatus::ENABLED) {
            return ApiResponse::error(50016, '请先禁用应用再进行卸载操作');
        }

        if ($app->is_system) {
            return ApiResponse::error(50014, '系统应用不可卸载');
        }

        $dependents = AppDependency::where('depend_app_id', $appId)
            ->where('app_id', '!=', $appId)
            ->pluck('app_id')
            ->toArray();

        $installedDependents = AppModel::whereIn('app_id', $dependents)
            ->whereIn('status', [AppStatus::INSTALLED, AppStatus::ENABLED, AppStatus::DISABLED])
            ->pluck('name', 'app_id')
            ->toArray();

        if (! empty($installedDependents)) {
            $names = implode('、', $installedDependents);

            return ApiResponse::error(50015, "以下应用依赖此应用，无法卸载：{$names}");
        }

        return $this->executeUninstall($app);
    }

    public function upgrade(string $appId, string $targetVersion = ''): array
    {
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装');
        }

        if ($app->status === AppStatus::ENABLED) {
            return ApiResponse::error(50016, '请先禁用应用再进行升级操作');
        }

        $marketService = app(AppMarketService::class);
        $updateInfo = $marketService->checkAppUpdate($appId, $app->version);

        if (! $updateInfo) {
            return ApiResponse::error(50010, '没有可用的更新');
        }

        // 确定目标版本：未指定则取最新；指定则校验合法性
        if (empty($targetVersion)) {
            $targetVersion = $updateInfo['version'];
        } else {
            $availableVersions = $updateInfo['available_versions'] ?? [
                ['version' => $updateInfo['version']],
            ];
            $validVersions = array_column($availableVersions, 'version');
            if (!in_array($targetVersion, $validVersions, true)) {
                return ApiResponse::error(50010, '目标版本不可用：' . $targetVersion);
            }
            if (version_compare($targetVersion, $app->version, '<=')) {
                return ApiResponse::error(50010, '目标版本必须高于当前版本');
            }
        }

        $zipPath = $marketService->downloadPackage($appId, $targetVersion);

        try {
            $validation = $this->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $validation;
            }

            $newManifest = $validation['data']['manifest'];

            return $this->executeUpgrade($app, $zipPath, $newManifest);
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        }
    }

    public function validatePackage(string $zipPath): array
    {
        if (! File::exists($zipPath)) {
            return ApiResponse::error(50001, '应用包文件不存在');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return ApiResponse::error(50001, '应用包格式无效，无法解压');
        }

        $manifestContent = $zip->getFromName('manifest.json');
        if ($manifestContent === false) {
            $zip->close();

            return ApiResponse::error(50002, '应用包缺少 manifest.json');
        }

        $manifest = json_decode($manifestContent, true);
        if (! $manifest || ! is_array($manifest)) {
            $zip->close();

            return ApiResponse::error(50002, 'manifest.json 格式错误');
        }

        $manifestValidation = $this->validateManifest($manifest);
        if ($manifestValidation !== null) {
            $zip->close();

            return $manifestValidation;
        }

        $hasProvider = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with($name, 'ServiceProvider.php')) {
                $hasProvider = true;
                break;
            }
        }

        if (! $hasProvider) {
            $zip->close();

            return ApiResponse::error(50001, '应用包缺少 ServiceProvider.php');
        }

        $zip->close();

        return ApiResponse::success(['manifest' => $manifest], '验证通过');
    }

    public function validateManifest(array $manifest): ?array
    {
        $required = ['id', 'name', 'version', 'providers'];
        foreach ($required as $field) {
            if (empty($manifest[$field])) {
                return ApiResponse::error(50002, "manifest.json 缺少必填字段：{$field}");
            }
        }

        if (! preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)?$/', $manifest['id'])) {
            return ApiResponse::error(50002, '应用ID格式无效，需为 小写字母开头 或 开发者标识.应用名 格式');
        }

        if (! preg_match('/^\d+\.\d+\.\d+/', $manifest['version'])) {
            return ApiResponse::error(50002, '版本号格式无效，需遵循语义化版本规范');
        }

        return null;
    }

    protected function resolveAppIcon(string $appId, ?string $manifestIcon, ?string $currentIcon = null): ?string
    {
        if (! empty($manifestIcon)) {
            return $manifestIcon;
        }
        if (! empty($currentIcon)) {
            return $currentIcon;
        }
        try {
            $result = $this->marketService->getAppDetail($appId);
            if ($result['code'] === 0 && ! empty($result['data']['icon'])) {
                return $result['data']['icon'];
            }
        } catch (\Throwable $e) {
        }

        return null;
    }

    protected function checkRequirements(array $manifest): ?array
    {
        $require = $manifest['require'] ?? [];

        if (isset($require['php'])) {
            $phpVersion = PHP_VERSION;
            if (! $this->satisfiesVersion($phpVersion, $require['php'])) {
                return ApiResponse::error(50003, "PHP版本不满足要求：需要{$require['php']}，当前{$phpVersion}");
            }
        }

        if (isset($require['cmspro'])) {
            $cmsproVersion = config('app.version', '5.0.1');
            if (! $this->satisfiesVersion($cmsproVersion, $require['cmspro'])) {
                return ApiResponse::error(50003, "CmsPro版本不满足要求：需要{$require['cmspro']}，当前{$cmsproVersion}");
            }
        }

        return null;
    }

    protected function checkDependencies(array $manifest): ?array
    {
        $deps = $manifest['dependencies']['app_ids'] ?? [];
        if (empty($deps)) {
            return null;
        }

        foreach ($deps as $depAppId) {
            $depApp = AppModel::where('app_id', $depAppId)->first();

            if (! $depApp) {
                return ApiResponse::error(50004, "依赖应用「{$depAppId}」未安装");
            }

            if ($depApp->status !== AppStatus::ENABLED) {
                return ApiResponse::error(50017, "依赖应用「{$depAppId}」未启用，请先启用后再安装");
            }
        }

        return null;
    }

    /**
     * 检测前台路由冲突。
     *
     * 遍历已安装且已启用的应用，读取其 manifest 中的 home_routes 字段，
     * 与待安装应用的 home_routes 比对，发现相同路径时返回冲突详情。
     */
    protected function checkHomeRoutesConflict(array $manifest): ?array
    {
        $newRoutes = $manifest['home_routes'] ?? [];
        if (empty($newRoutes)) {
            return null;
        }

        $conflicts = [];
        $appId = $manifest['id'];

        // 查询所有已安装应用（包含已启用和未启用的，因为已安装未启用也可能被启用）
        $installedApps = AppModel::whereIn('status', [
            AppStatus::INSTALLED,
            AppStatus::DISABLED,
            AppStatus::ENABLED,
        ])->get();

        foreach ($installedApps as $app) {
            $otherManifest = $app->manifest ?? [];
            $otherRoutes = $otherManifest['home_routes'] ?? [];
            if (empty($otherRoutes)) {
                continue;
            }

            foreach ($newRoutes as $path => $title) {
                if (isset($otherRoutes[$path])) {
                    $conflicts[] = [
                        'path' => $path,
                        'current_app' => $otherManifest['name'] ?? $app->app_id,
                        'current_title' => $otherRoutes[$path],
                        'incoming_app' => $manifest['name'] ?? $appId,
                        'incoming_title' => $title,
                    ];
                }
            }
        }

        if (empty($conflicts)) {
            return null;
        }

        // 构建冲突提示信息
        $lines = [];
        foreach ($conflicts as $i => $c) {
            $lines[] = ($i + 1) . ". 路由 {$c['path']}：已被「{$c['current_app']}」占用（{$c['current_title']}），与「{$c['incoming_app']}」冲突（{$c['incoming_title']}）";
        }
        $message = "检测到前台路由冲突：\n" . implode("\n", $lines) . "\n请先禁用或卸载冲突应用后再安装。";

        return ApiResponse::error(50019, $message, ['conflicts' => $conflicts]);
    }

    protected function executeLocalInstall(string $appPath, array $manifest): array
    {
        $appId = $manifest['id'];
        $operatorId = auth('admin')->id();

        try {
            $this->safeRebuildCache();

            $this->runMigrations($appPath);
        } catch (\Throwable $e) {
            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'] ?? null,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50008, '安装失败：' . $e->getMessage());
        }

        try {
            DB::beginTransaction();

            if (File::exists($appPath . '/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'install');
            }

            $this->registerMenus($manifest);

            $this->registerConfigGroups($manifest);

            $this->registerPermissions($manifest);

            // 权限和菜单注册完成后，执行安装后脚本（角色权限/菜单分配等）
            if (File::exists($appPath . '/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'postInstall');
            }

            AppModel::create([
                'app_id' => $appId,
                'name' => $manifest['name'],
                'description' => $manifest['description'] ?? null,
                'version' => $manifest['version'],
                'author' => $manifest['author'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $manifest['icon'] ?? null),
                'path' => $appPath,
                'status' => AppStatus::INSTALLED,
                'is_system' => false,
                'manifest' => $manifest,
                'install_time' => now(),
            ]);

            if (! empty($manifest['dependencies']['app_ids'])) {
                foreach ($manifest['dependencies']['app_ids'] as $depAppId) {
                    AppDependency::create([
                        'app_id' => $appId,
                        'depend_app_id' => $depAppId,
                        'depend_version' => $manifest['dependencies']['versions'][$depAppId] ?? null,
                    ]);
                }
            }

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'],
                'operator_id' => $operatorId,
                'result' => 1,
                'detail' => [
                    'menus_count' => count($manifest['menus'] ?? []),
                    'permissions_count' => count($manifest['permissions'] ?? []),
                    'config_groups_count' => count($manifest['config_groups'] ?? []),
                ],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            $this->rollbackMigrations($appPath);

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'] ?? null,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50008, '安装失败：' . $e->getMessage());
        }

        $this->createAssetSymlink($appId, $appPath);

        $this->hookManager->doAction('app.installed', $appId);

        return ApiResponse::success(null, '应用安装成功');
    }

    protected function executeInstall(string $zipPath, array $manifest): array
    {
        $appId = $manifest['id'];
        $appPath = config('apps.path').'/'.app_id_to_class_name($appId);
        $operatorId = auth('admin')->id();

        try {
            $zip = new ZipArchive;
            $zip->open($zipPath);
            if (!$zip->extractTo($appPath)) {
                $zip->close();
                throw new \RuntimeException('ZIP 解压失败，请检查目录权限');
            }
            $zip->close();

            $this->fixExtractedPaths($appPath);

            $this->safeRebuildCache();

            $this->runMigrations($appPath);
        } catch (\Throwable $e) {
            if (File::isDirectory($appPath)) {
                File::deleteDirectory($appPath);
            }

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'] ?? null,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50008, '安装失败：'.$e->getMessage());
        }

        try {
            DB::beginTransaction();

            if (File::exists($appPath.'/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'install');
            }

            $this->registerMenus($manifest);

            $this->registerConfigGroups($manifest);

            $this->registerPermissions($manifest);

            // 权限和菜单注册完成后，执行安装后脚本（角色权限/菜单分配等）
            if (File::exists($appPath . '/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'postInstall');
            }

            AppModel::create([
                'app_id' => $appId,
                'name' => $manifest['name'],
                'description' => $manifest['description'] ?? null,
                'version' => $manifest['version'],
                'author' => $manifest['author'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $manifest['icon'] ?? null),
                'path' => $appPath,
                'status' => AppStatus::INSTALLED,
                'is_system' => false,
                'manifest' => $manifest,
                'install_time' => now(),
            ]);

            if (! empty($manifest['dependencies']['app_ids'])) {
                foreach ($manifest['dependencies']['app_ids'] as $depAppId) {
                    AppDependency::create([
                        'app_id' => $appId,
                        'depend_app_id' => $depAppId,
                        'depend_version' => $manifest['dependencies']['versions'][$depAppId] ?? null,
                    ]);
                }
            }

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'],
                'operator_id' => $operatorId,
                'result' => 1,
                'detail' => [
                    'menus_count' => count($manifest['menus'] ?? []),
                    'permissions_count' => count($manifest['permissions'] ?? []),
                    'config_groups_count' => count($manifest['config_groups'] ?? []),
                ],
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            $this->rollbackMigrations($appPath);

            if (File::isDirectory($appPath)) {
                File::deleteDirectory($appPath);
            }

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::INSTALL->value,
                'version_to' => $manifest['version'] ?? null,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50008, '安装失败：'.$e->getMessage());
        }

        $this->createAssetSymlink($appId, $appPath);

        $this->hookManager->doAction('app.installed', $appId);

        return ApiResponse::success(null, '应用安装成功');
    }

    protected function executeUninstall(AppModel $app): array
    {
        $appId = $app->app_id;
        $appPath = $this->resolveAppPath($app);
        $operatorId = auth('admin')->id();

        if ($app->status === AppStatus::ENABLED) {
            $this->hookManager->removeHooksByApp($appId);
        }

        if (File::exists($appPath.'/Install.php')) {
            $this->runInstallScript($appPath, $app->manifest ?? [], 'uninstall');
        }

        $this->rollbackMigrations($appPath);

        try {
            DB::beginTransaction();

            AdminMenu::where('app_id', $appId)->each(function ($menu) {
                AdminRoleMenu::where('menu_id', $menu->id)->delete();
                $menu->delete();
            });

            $configGroupIds = ConfigGroup::where('app_id', $appId)->pluck('id');
            if ($configGroupIds->isNotEmpty()) {
                ConfigItem::whereIn('group_id', $configGroupIds)->delete();
                ConfigGroup::whereIn('id', $configGroupIds)->delete();
            }

            AdminPermission::where('app_id', $appId)->each(function ($perm) {
                AdminRolePermission::where('permission_id', $perm->id)->delete();
                $perm->delete();
            });

            AppDependency::where('app_id', $appId)->delete();

            $app->delete();

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UNINSTALL->value,
                'version_from' => $app->version,
                'operator_id' => $operatorId,
                'result' => 1,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            $this->runMigrations($appPath);

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UNINSTALL->value,
                'version_from' => $app->version,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50009, '卸载失败：'.$e->getMessage());
        }

        $this->removeAssetSymlink($appId);

        $this->hookManager->doAction('app.uninstalled', $appId);

        // 清除缓存：services.php 中可能仍引用已卸载应用的 ServiceProvider，
        // 路由缓存中可能仍包含已卸载应用的路由
        $this->safeRebuildCache();

        return ApiResponse::success(null, '应用卸载成功');
    }

    public function deleteAppFiles(string $appId): array
    {
        $app = AppModel::where('app_id', $appId)->first();
        if ($app) {
            return ApiResponse::error(50018, '已安装的应用无法删除，请先卸载');
        }

        $appsPath = app_path('Apps');
        $manifestPath = null;
        $appDir = null;

        if (is_dir($appsPath)) {
            $dirs = scandir($appsPath);
            foreach ($dirs as $dir) {
                if ($dir === '.' || $dir === '..') {
                    continue;
                }

                $mf = $appsPath . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . 'manifest.json';
                if (! file_exists($mf)) {
                    continue;
                }

                $manifest = json_decode(file_get_contents($mf), true);
                if (($manifest['id'] ?? '') === $appId) {
                    $manifestPath = $mf;
                    $appDir = $appsPath . DIRECTORY_SEPARATOR . $dir;
                    break;
                }
            }
        }

        if (! $appDir || ! is_dir($appDir)) {
            return ApiResponse::error(50006, '应用不存在');
        }

        $this->removeAssetSymlink($appId);

        File::deleteDirectory($appDir);

        // 清除缓存：应用目录已删除，缓存中仍有该应用的注册信息
        $this->safeRebuildCache();

        return ApiResponse::success(null, '应用删除成功');
    }

    protected function executeUpgrade(AppModel $app, string $zipPath, array $newManifest): array
    {
        $appId = $app->app_id;
        $oldVersion = $app->version;
        $newVersion = $newManifest['version'];
        $isSameVersion = ($oldVersion === $newVersion);
        $operatorId = auth('admin')->id();
        $appPath = $this->resolveAppPath($app);

        try {
            $zip = new ZipArchive;
            $zip->open($zipPath);
            if (!$zip->extractTo($appPath)) {
                $zip->close();
                throw new \RuntimeException('ZIP 解压失败，请检查目录权限');
            }
            $zip->close();

            $this->fixExtractedPaths($appPath);

            $this->safeRebuildCache();

            // 升级后刷新前端资源：先移除旧的 public/apps/{appId}，再重新发布
            $this->removeAssetSymlink($appId);
            $this->createAssetSymlink($appId, $appPath);

            $this->runMigrations($appPath);
        } catch (\Throwable $e) {
            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UPGRADE->value,
                'version_from' => $oldVersion,
                'version_to' => $newVersion,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50010, '升级失败：'.$e->getMessage());
        }

        try {
            DB::beginTransaction();

            if (File::exists($appPath.'/Install.php')) {
                $this->runInstallScript($appPath, $newManifest, 'upgrade', $oldVersion, $newVersion);
            }

            $this->updateMenus($app, $newManifest);
            $this->updatePermissions($app, $newManifest);
            $this->registerConfigGroups($newManifest, $app);

            $app->update([
                'name' => $newManifest['name'],
                'description' => $newManifest['description'] ?? null,
                'version' => $newVersion,
                'author' => $newManifest['author'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $newManifest['icon'] ?? null, $app->icon),
                'manifest' => $newManifest,
            ]);

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UPGRADE->value,
                'version_from' => $oldVersion,
                'version_to' => $newVersion,
                'operator_id' => $operatorId,
                'result' => 1,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UPGRADE->value,
                'version_from' => $oldVersion,
                'version_to' => $newVersion,
                'operator_id' => $operatorId,
                'result' => 0,
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50010, '升级失败：'.$e->getMessage());
        }

        $this->hookManager->doAction('app.upgraded', $appId, $oldVersion, $newVersion);

        if ($isSameVersion) {
            return ApiResponse::success(null, "应用已覆盖安装（v{$newVersion}）");
        }

        return ApiResponse::success(null, "应用已从 {$oldVersion} 升级到 {$newVersion}");
    }

    protected function runInstallScript(string $appPath, array $manifest, string $method, ?string $fromVersion = null, ?string $toVersion = null): void
    {
        $appId = $manifest['id'];
        $className = $manifest['install'] ?? 'Install';
        $fullClass = 'App\\Apps\\'.app_id_to_class_name($appId)."\\{$className}";

        if (class_exists($fullClass)) {
            $instance = new $fullClass;
            if ($method === 'upgrade' && method_exists($instance, 'upgrade')) {
                $instance->upgrade($fromVersion ?? '', $toVersion ?? '');
            } elseif (method_exists($instance, $method)) {
                $instance->$method();
            }
        }
    }

    protected function runMigrations(string $appPath): void
    {
        $migrationPath = $appPath.'/Migrations';
        if (! File::isDirectory($migrationPath)) {
            return;
        }

        $relativePath = str_replace(
            [base_path().'/', base_path().'\\'],
            '',
            $migrationPath
        );
        $relativePath = str_replace('\\', '/', $relativePath);

        $migrationFiles = File::glob($migrationPath.'/*.php');
        sort($migrationFiles);

        $pendingMigrations = [];
        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);
            if (! DB::table('migrations')->where('migration', $migrationName)->exists()) {
                $pendingMigrations[] = $migrationName;
            }
        }

        if (empty($pendingMigrations)) {
            return;
        }

        $this->syncExistingMigrations($migrationFiles);

        Artisan::call('migrate', [
            '--path' => $relativePath,
            '--force' => true,
        ]);

        $output = Artisan::output();
        if (str_contains($output, 'ErrorException') || str_contains($output, 'SQLSTATE')) {
            throw new \RuntimeException('数据库迁移执行失败：'.$output);
        }
    }

    protected function syncExistingMigrations(array $migrationFiles): void
    {
        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            if ($this->isMigrationAlreadyApplied($file)) {
                DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => 0,
                ]);
            }
        }
    }

    protected function isMigrationAlreadyApplied(string $file): bool
    {
        $content = file_get_contents($file);

        if (preg_match_all("/Schema::create\(\s*'(\w+)'/", $content, $matches)) {
            foreach ($matches[1] as $table) {
                if (! Schema::hasTable($table)) {
                    return false;
                }
            }

            return true;
        }

        if (preg_match_all("/\\\$table->(?:string|integer|bigInteger|unsignedBigInteger|text|longText|mediumText|timestamp|timestamps|decimal|float|boolean|enum|json|jsonb|date|dateTime|binary|uuid|macAddress|ipAddress|rememberToken|softDeletes)\(\s*'(\w+)'/", $content, $colMatches)) {
            if (preg_match("/Schema::table\(\s*'(\w+)'/", $content, $tableMatch)) {
                $table = $tableMatch[1];
                if (Schema::hasTable($table)) {
                    $allColsExist = true;
                    foreach ($colMatches[1] as $col) {
                        if (! Schema::hasColumn($table, $col)) {
                            $allColsExist = false;
                            break;
                        }
                    }

                    return $allColsExist;
                }
            }
        }

        return false;
    }

    protected function rollbackMigrations(string $appPath): void
    {
        $migrationPath = $appPath.'/Migrations';
        if (! File::isDirectory($migrationPath)) {
            return;
        }

        $files = File::glob($migrationPath.'/*.php');
        if (empty($files)) {
            return;
        }

        foreach (array_reverse($files) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);
            $migrationName = preg_replace('/^\d{4}_\d{2}_\d{2}_\d{6}_/', '', $migrationName);

            $relativePath = str_replace(
                [base_path().'/', base_path().'\\'],
                '',
                $migrationPath
            );
            $relativePath = str_replace('\\', '/', $relativePath);

            Artisan::call('migrate:rollback', [
                '--path' => $relativePath,
                '--step' => 1,
                '--force' => true,
            ]);
        }
    }

    protected function registerMenus(array $manifest): void
    {
        $appId = $manifest['id'];
        $menus = $manifest['menus'] ?? [];

        foreach ($menus as $menuData) {
            $parentId = $this->resolveParentMenu($menuData, $appId);

            if ($parentId && isset($menuData['children'])) {
                // 先创建父级目录菜单（去掉 children 字段，避免 createMenuRecord 重复处理）
                $dirData = array_diff_key($menuData, ['children' => true]);
                $directoryMenu = $this->createMenuRecord($dirData, $parentId, $appId, 'admin');
                // 子菜单挂在父级目录下
                foreach ($menuData['children'] as $child) {
                    $this->createMenuRecord($child, $directoryMenu->id, $appId, 'admin');
                }
            } else {
                $this->createMenuRecord($menuData, $parentId, $appId, 'admin');
            }
        }

        $userMenus = $manifest['user_menus'] ?? [];
        foreach ($userMenus as $menuData) {
            $parentId = $this->resolveParentMenu($menuData, $appId);

            if ($parentId && isset($menuData['children'])) {
                foreach ($menuData['children'] as $child) {
                    $this->createMenuRecord($child, $parentId, $appId, 'user');
                }
            } else {
                $this->createMenuRecord($menuData, $parentId, $appId, 'user');
            }
        }

        // 前端导航菜单
        $homeMenus = $manifest['home_menus'] ?? [];
        foreach ($homeMenus as $menuData) {
            $this->createMenuRecord($menuData, null, $appId, 'home');
        }
    }

    protected function resolveParentMenu(array $menuData, string $appId): ?int
    {
        if (! isset($menuData['parent'])) {
            return null;
        }

        $parent = $menuData['parent'];

        if (is_numeric($parent)) {
            $menu = AdminMenu::find((int) $parent);

            return $menu?->id;
        }

        if (str_starts_with($parent, '/')) {
            $menu = AdminMenu::where('path', $parent)->first();
            if ($menu) {
                return $menu->id;
            }
        }

        $menu = AdminMenu::where('name', $parent)->first();

        return $menu?->id;
    }

    protected function createMenuRecord(array $data, ?int $parentId, string $appId, string $terminalType = 'admin'): AdminMenu
    {
        $path = $data['path'] ?? '';
        $existingMenu = AdminMenu::where('app_id', $appId)
            ->where('path', $path)
            ->where('parent_id', $parentId ?? 0)
            ->where('terminal_type', $terminalType)
            ->first();

        if ($existingMenu) {
            $menu = $existingMenu;
            $menu->update([
                'name' => $data['title'],
                'icon' => $data['icon'] ?? $menu->icon,
                'sort' => $data['order'] ?? $menu->sort,
            ]);
        } else {
            $menu = AdminMenu::create([
                'parent_id' => $parentId ?? 0,
                'name' => $data['title'],
                'icon' => $data['icon'] ?? '',
                'path' => $path,
                'type' => isset($data['children']) ? 1 : 2,
                'visible' => 1,
                'sort' => $data['order'] ?? 0,
                'status' => Status::ENABLED,
                'terminal_type' => $terminalType,
                'app_id' => $appId,
            ]);
        }

        if (isset($data['children'])) {
            foreach ($data['children'] as $child) {
                $this->createMenuRecord($child, $menu->id, $appId, $terminalType);
            }
        }

        return $menu;
    }

    protected function registerMenusForUpgrade(array $manifest, Status $defaultStatus): void
    {
        $appId = $manifest['id'];
        $menus = $manifest['menus'] ?? [];

        foreach ($menus as $menuData) {
            $parentId = $this->resolveParentMenu($menuData, $appId);

            if ($parentId && isset($menuData['children'])) {
                $dirData = array_diff_key($menuData, ['children' => true]);
                $directoryMenu = $this->createMenuRecordForUpgrade($dirData, $parentId, $appId, 'admin', $defaultStatus);
                foreach ($menuData['children'] as $child) {
                    $this->createMenuRecordForUpgrade($child, $directoryMenu->id, $appId, 'admin', $defaultStatus);
                }
            } else {
                $this->createMenuRecordForUpgrade($menuData, $parentId, $appId, 'admin', $defaultStatus);
            }
        }

        $userMenus = $manifest['user_menus'] ?? [];
        foreach ($userMenus as $menuData) {
            $parentId = $this->resolveParentMenu($menuData, $appId);

            if ($parentId && isset($menuData['children'])) {
                $dirData = array_diff_key($menuData, ['children' => true]);
                $directoryMenu = $this->createMenuRecordForUpgrade($dirData, $parentId, $appId, 'user', $defaultStatus);
                foreach ($menuData['children'] as $child) {
                    $this->createMenuRecordForUpgrade($child, $directoryMenu->id, $appId, 'user', $defaultStatus);
                }
            } else {
                $this->createMenuRecordForUpgrade($menuData, $parentId, $appId, 'user', $defaultStatus);
            }
        }

        // 前端导航菜单
        $homeMenus = $manifest['home_menus'] ?? [];
        foreach ($homeMenus as $menuData) {
            $this->createMenuRecordForUpgrade($menuData, null, $appId, 'home', $defaultStatus);
        }
    }

    protected function createMenuRecordForUpgrade(array $data, ?int $parentId, string $appId, string $terminalType, Status $defaultStatus): AdminMenu
    {
        $path = $data['path'] ?? '';
        $existingMenu = AdminMenu::where('app_id', $appId)
            ->where('path', $path)
            ->where('parent_id', $parentId ?? 0)
            ->where('terminal_type', $terminalType)
            ->first();

        if ($existingMenu) {
            $menu = $existingMenu;
            $menu->update([
                'name' => $data['title'],
                'icon' => $data['icon'] ?? $menu->icon,
                'sort' => $data['order'] ?? $menu->sort,
            ]);
        } else {
            $menu = AdminMenu::create([
                'parent_id' => $parentId ?? 0,
                'name' => $data['title'],
                'icon' => $data['icon'] ?? '',
                'path' => $path,
                'type' => isset($data['children']) ? 1 : 2,
                'visible' => 1,
                'sort' => $data['order'] ?? 0,
                'status' => $defaultStatus,
                'terminal_type' => $terminalType,
                'app_id' => $appId,
            ]);
        }

        if (isset($data['children'])) {
            foreach ($data['children'] as $child) {
                $this->createMenuRecordForUpgrade($child, $menu->id, $appId, $terminalType, $defaultStatus);
            }
        }

        return $menu;
    }

    protected function registerConfigGroups(array $manifest, ?AppModel $app = null): void
    {
        $appId = $manifest['id'];
        $groups = $manifest['config_groups'] ?? [];
        $appDisabled = $app && $app->status !== AppStatus::ENABLED;
        $defaultStatus = $appDisabled ? Status::DISABLED : Status::ENABLED;

        foreach ($groups as $groupData) {
            $groupCode = "app_".str_replace('.', '_', $appId)."_".($groupData['name'] ?? $groupData['title']);

            $group = ConfigGroup::updateOrCreate(
                ['code' => $groupCode],
                [
                    'name' => $groupData['title'],
                    'app_id' => $appId,
                    'sort' => 0,
                    'status' => $defaultStatus,
                ]
            );

            $items = $groupData['items'] ?? [];
            foreach ($items as $index => $itemData) {
                $itemCode = "app_".str_replace('.', '_', $appId)."_".$itemData['name'];

                $existing = ConfigItem::where('code', $itemCode)->first();

                if ($existing) {
                    $existing->update([
                        'group_id' => $group->id,
                        'name' => $itemData['title'],
                        'type' => $itemData['type'] ?? 'text',
                        'options' => $itemData['options'] ?? null,
                        'tips' => $itemData['tips'] ?? null,
                        'sort' => $index,
                        'status' => $defaultStatus,
                    ]);
                } else {
                    ConfigItem::create([
                        'group_id' => $group->id,
                        'name' => $itemData['title'],
                        'code' => $itemCode,
                        'value' => $itemData['value'] ?? '',
                        'type' => $itemData['type'] ?? 'text',
                        'options' => $itemData['options'] ?? null,
                        'tips' => $itemData['tips'] ?? null,
                        'sort' => $index,
                        'status' => $defaultStatus,
                    ]);
                }
            }
        }
    }

    protected function registerPermissions(array $manifest): void
    {
        $appId = $manifest['id'];
        $permissions = $manifest['permissions'] ?? [];

        foreach ($permissions as $perm) {
            if (is_array($perm)) {
                $code = $perm['code'];
                $name = $perm['name'] ?? $code;
            } else {
                $code = $perm;
                $name = $perm;
            }

            AdminPermission::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'module' => $appId,
                    'app_id' => $appId,
                ]
            );
        }
    }

    protected function updateMenus(AppModel $app, array $newManifest): void
    {
        $appId = $app->app_id;
        $newMenus = $newManifest['menus'] ?? [];
        $appDisabled = $app->status !== AppStatus::ENABLED;
        $defaultStatus = $appDisabled ? Status::DISABLED : Status::ENABLED;

        if (! empty($newMenus) && isset($newMenus[0]['parent'])) {
            $this->migrateToParentedMode($app, $newManifest);

            return;
        }

        $topMenu = $this->findAppTopMenu($appId, $newMenus);

        if (! $topMenu) {
            $this->cleanupDuplicateMenus($appId, $newMenus);
            $this->registerMenusForUpgrade($newManifest, $defaultStatus);
            $this->updateHomeMenus($appId, $newManifest, $defaultStatus);
            $this->updateUserMenus($appId, $newManifest, $defaultStatus);

            return;
        }

        if (! empty($newMenus)) {
            $newTopData = $newMenus[0];
            $topMenu->update([
                'name' => $newTopData['title'],
                'icon' => $newTopData['icon'] ?? $topMenu->icon,
                'path' => $newTopData['path'] ?? $topMenu->path,
                'sort' => $newTopData['order'] ?? $topMenu->sort,
                'app_id' => $appId,
            ]);
        }

        $existingChildren = AdminMenu::where('parent_id', $topMenu->id)
            ->get()
            ->keyBy('path');

        $newChildPaths = [];

        if (! empty($newMenus[0]['children'])) {
            foreach ($newMenus[0]['children'] as $childData) {
                $childPath = $childData['path'] ?? '';
                $newChildPaths[] = $childPath;

                $existing = $existingChildren->get($childPath);
                if ($existing) {
                    $existing->update([
                        'name' => $childData['title'],
                        'icon' => $childData['icon'] ?? $existing->icon,
                        'sort' => $childData['order'] ?? $existing->sort,
                        'app_id' => $appId,
                    ]);
                } else {
                    AdminMenu::create([
                        'parent_id' => $topMenu->id,
                        'name' => $childData['title'],
                        'icon' => $childData['icon'] ?? '',
                        'path' => $childPath,
                        'type' => 2,
                        'visible' => 1,
                        'sort' => $childData['order'] ?? 0,
                        'status' => $defaultStatus,
                        'app_id' => $appId,
                    ]);
                }
            }
        }

        $existingChildren->each(function ($child) use ($newChildPaths) {
            if (! in_array($child->path, $newChildPaths)) {
                AdminRoleMenu::where('menu_id', $child->id)->delete();
                $child->delete();
            }
        });

        // 升级前端导航菜单和用户端菜单
        $this->updateHomeMenus($appId, $newManifest, $defaultStatus);
        $this->updateUserMenus($appId, $newManifest, $defaultStatus);
    }

    /**
     * 升级前端导航菜单（home_menus）。
     *
     * 按 path 匹配已有菜单进行增量更新：已存在的更新属性，新增的创建，manifest 中不存在的删除。
     */
    protected function updateHomeMenus(string $appId, array $newManifest, Status $defaultStatus): void
    {
        $newHomeMenus = $newManifest['home_menus'] ?? [];
        if (empty($newHomeMenus)) {
            // 新 manifest 无 home_menus，删除该应用所有 home 类型菜单
            AdminMenu::where('app_id', $appId)
                ->where('terminal_type', 'home')
                ->each(function ($menu) {
                    AdminRoleMenu::where('menu_id', $menu->id)->delete();
                    AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                        AdminRoleMenu::where('menu_id', $child->id)->delete();
                        $child->delete();
                    });
                    $menu->delete();
                });

            return;
        }

        $existingHomeMenus = AdminMenu::where('app_id', $appId)
            ->where('terminal_type', 'home')
            ->where('parent_id', 0)
            ->get()
            ->keyBy('path');

        $newPaths = [];
        foreach ($newHomeMenus as $menuData) {
            $path = $menuData['path'] ?? '';
            $newPaths[] = $path;

            $existing = $existingHomeMenus->get($path);
            if ($existing) {
                $existing->update([
                    'name' => $menuData['title'],
                    'icon' => $menuData['icon'] ?? $existing->icon,
                    'sort' => $menuData['order'] ?? $existing->sort,
                ]);
            } else {
                $existing = AdminMenu::create([
                    'parent_id' => 0,
                    'name' => $menuData['title'],
                    'icon' => $menuData['icon'] ?? '',
                    'path' => $path,
                    'type' => 2,
                    'visible' => 1,
                    'sort' => $menuData['order'] ?? 0,
                    'status' => $defaultStatus,
                    'terminal_type' => 'home',
                    'app_id' => $appId,
                ]);
            }

            // 处理子菜单（children）增量更新
            $this->updateMenuChildren($existing, $menuData['children'] ?? [], $appId, $defaultStatus, 'home');
        }

        // 删除新 manifest 中不存在的旧菜单
        $existingHomeMenus->each(function ($menu) use ($newPaths) {
            if (! in_array($menu->path, $newPaths)) {
                AdminRoleMenu::where('menu_id', $menu->id)->delete();
                AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                    AdminRoleMenu::where('menu_id', $child->id)->delete();
                    $child->delete();
                });
                $menu->delete();
            }
        });
    }

    /**
     * 升级用户端菜单（user_menus）。
     *
     * 按 path 匹配已有菜单进行增量更新：已存在的更新属性，新增的创建，manifest 中不存在的删除。
     */
    protected function updateUserMenus(string $appId, array $newManifest, Status $defaultStatus): void
    {
        $newUserMenus = $newManifest['user_menus'] ?? [];
        if (empty($newUserMenus)) {
            // 新 manifest 无 user_menus，删除该应用所有 user 类型菜单
            AdminMenu::where('app_id', $appId)
                ->where('terminal_type', 'user')
                ->each(function ($menu) {
                    AdminRoleMenu::where('menu_id', $menu->id)->delete();
                    AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                        AdminRoleMenu::where('menu_id', $child->id)->delete();
                        $child->delete();
                    });
                    $menu->delete();
                });

            return;
        }

        $existingUserMenus = AdminMenu::where('app_id', $appId)
            ->where('terminal_type', 'user')
            ->where('parent_id', 0)
            ->get()
            ->keyBy('path');

        $newPaths = [];
        foreach ($newUserMenus as $menuData) {
            $path = $menuData['path'] ?? '';
            $newPaths[] = $path;

            $existing = $existingUserMenus->get($path);
            if ($existing) {
                $existing->update([
                    'name' => $menuData['title'],
                    'icon' => $menuData['icon'] ?? $existing->icon,
                    'sort' => $menuData['order'] ?? $existing->sort,
                ]);
            } else {
                $existing = AdminMenu::create([
                    'parent_id' => 0,
                    'name' => $menuData['title'],
                    'icon' => $menuData['icon'] ?? '',
                    'path' => $path,
                    'type' => 2,
                    'visible' => 1,
                    'sort' => $menuData['order'] ?? 0,
                    'status' => $defaultStatus,
                    'terminal_type' => 'user',
                    'app_id' => $appId,
                ]);
            }

            // 处理子菜单（children）增量更新
            $this->updateMenuChildren($existing, $menuData['children'] ?? [], $appId, $defaultStatus, 'user');
        }

        // 删除新 manifest 中不存在的旧菜单
        $existingUserMenus->each(function ($menu) use ($newPaths) {
            if (! in_array($menu->path, $newPaths)) {
                AdminRoleMenu::where('menu_id', $menu->id)->delete();
                AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                    AdminRoleMenu::where('menu_id', $child->id)->delete();
                    $child->delete();
                });
                $menu->delete();
            }
        });
    }

    /**
     * 升级菜单的子菜单（children）增量更新。
     *
     * 按 path 匹配已有子菜单：已存在的更新属性，新增的创建，manifest 中不存在的删除。
     */
    protected function updateMenuChildren(AdminMenu $parentMenu, array $children, string $appId, Status $defaultStatus, string $terminalType): void
    {
        $existingChildren = AdminMenu::where('parent_id', $parentMenu->id)
            ->where('terminal_type', $terminalType)
            ->get()
            ->keyBy('path');

        $newChildPaths = [];
        foreach ($children as $childData) {
            $childPath = $childData['path'] ?? '';
            $newChildPaths[] = $childPath;

            $existing = $existingChildren->get($childPath);
            if ($existing) {
                $existing->update([
                    'name' => $childData['title'],
                    'icon' => $childData['icon'] ?? $existing->icon,
                    'sort' => $childData['order'] ?? $existing->sort,
                    'app_id' => $appId,
                ]);
            } else {
                AdminMenu::create([
                    'parent_id' => $parentMenu->id,
                    'name' => $childData['title'],
                    'icon' => $childData['icon'] ?? '',
                    'path' => $childPath,
                    'type' => 2,
                    'visible' => 1,
                    'sort' => $childData['order'] ?? 0,
                    'status' => $defaultStatus,
                    'terminal_type' => $terminalType,
                    'app_id' => $appId,
                ]);
            }
        }

        // 删除新 manifest 中不存在的旧子菜单
        $existingChildren->each(function ($child) use ($newChildPaths) {
            if (! in_array($child->path, $newChildPaths)) {
                AdminRoleMenu::where('menu_id', $child->id)->delete();
                $child->delete();
            }
        });
    }

    protected function migrateToParentedMode(AppModel $app, array $newManifest): void
    {
        $appId = $app->app_id;
        $appDisabled = $app->status !== AppStatus::ENABLED;
        $defaultStatus = $appDisabled ? Status::DISABLED : Status::ENABLED;

        AdminMenu::where('app_id', $appId)->each(function ($menu) {
            AdminRoleMenu::where('menu_id', $menu->id)->delete();
            AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                AdminRoleMenu::where('menu_id', $child->id)->delete();
                $child->delete();
            });
            $menu->delete();
        });

        $this->registerMenusForUpgrade($newManifest, $defaultStatus);
    }

    protected function findAppTopMenu(string $appId, array $newMenus): ?AdminMenu
    {
        $topMenu = AdminMenu::where('app_id', $appId)
            ->where('parent_id', 0)
            ->where('terminal_type', 'admin')
            ->first();

        if ($topMenu) {
            return $topMenu;
        }

        $topMenu = AdminMenu::whereRaw('LOWER(app_id) = ?', [strtolower($appId)])
            ->where('parent_id', 0)
            ->where('terminal_type', 'admin')
            ->first();

        if ($topMenu) {
            return $topMenu;
        }

        if (! empty($newMenus[0]['path'])) {
            $topMenu = AdminMenu::where('app_id', $appId)
                ->where('path', $newMenus[0]['path'])
                ->where('parent_id', 0)
                ->where('terminal_type', 'admin')
                ->first();

            if ($topMenu) {
                return $topMenu;
            }
        }

        if (! empty($newMenus[0]['title'])) {
            $topMenu = AdminMenu::where('app_id', $appId)
                ->where('name', $newMenus[0]['title'])
                ->where('parent_id', 0)
                ->where('terminal_type', 'admin')
                ->first();

            if ($topMenu) {
                return $topMenu;
            }
        }

        return null;
    }

    protected function cleanupDuplicateMenus(string $appId, array $newMenus): void
    {
        $topPaths = [];
        if (! empty($newMenus[0]['path'])) {
            $topPaths[] = $newMenus[0]['path'];
        }

        $childPaths = [];
        if (! empty($newMenus[0]['children'])) {
            foreach ($newMenus[0]['children'] as $child) {
                if (! empty($child['path'])) {
                    $childPaths[] = $child['path'];
                }
            }
        }

        $allPaths = array_merge($topPaths, $childPaths);
        if (empty($allPaths)) {
            return;
        }

        // 仅清理当前应用的 admin 类型菜单，避免误删其他应用或 home/user 类型菜单
        $duplicateMenus = AdminMenu::where('app_id', $appId)
            ->where('terminal_type', 'admin')
            ->whereIn('path', $allPaths)
            ->get();
        foreach ($duplicateMenus as $menu) {
            AdminRoleMenu::where('menu_id', $menu->id)->delete();
            AdminMenu::where('parent_id', $menu->id)->each(function ($child) {
                AdminRoleMenu::where('menu_id', $child->id)->delete();
                $child->delete();
            });
            $menu->delete();
        }
    }

    protected function updatePermissions(AppModel $app, array $newManifest): void
    {
        $appId = $app->app_id;
        $newPermList = $newManifest['permissions'] ?? [];
        $appDisabled = $app->status !== AppStatus::ENABLED;

        $newPermCodes = [];
        foreach ($newPermList as $perm) {
            if (is_array($perm)) {
                $newPermCodes[$perm['code']] = $perm['name'] ?? $perm['code'];
            } else {
                $newPermCodes[$perm] = $perm;
            }
        }

        $existingPerms = AdminPermission::whereRaw('LOWER(app_id) = ?', [strtolower($appId)])
            ->get()
            ->keyBy('code');

        foreach ($newPermCodes as $code => $name) {
            if (! $existingPerms->has($code)) {
                AdminPermission::create([
                    'name' => $name,
                    'code' => $code,
                    'module' => $appId,
                    'app_id' => $appId,
                    'status' => $appDisabled ? Status::DISABLED : Status::ENABLED,
                ]);
            } else {
                $existingPerms[$code]->update([
                    'name' => $name,
                    'app_id' => $appId,
                ]);
            }
        }

        $existingPerms->each(function ($perm) use ($newPermCodes) {
            if (! array_key_exists($perm->code, $newPermCodes)) {
                AdminRolePermission::where('permission_id', $perm->id)->delete();
                $perm->delete();
            }
        });
    }

    protected function fixExtractedPaths(string $appPath): void
    {
        if (! File::isDirectory($appPath)) {
            return;
        }

        $allFiles = File::allFiles($appPath);
        $fixed = false;

        foreach ($allFiles as $file) {
            $fileName = $file->getFilename();

            if (! str_contains($fileName, '\\')) {
                continue;
            }

            $parts = explode('\\', $fileName);
            $correctFileName = array_pop($parts);
            $subDirs = implode('/', $parts);

            if (! empty($subDirs)) {
                $targetDir = $file->getPath().'/'.$subDirs;
                File::makeDirectory($targetDir, 0755, true, true);

                $targetPath = $targetDir.'/'.$correctFileName;
            } else {
                $targetPath = $file->getPath().'/'.$correctFileName;
            }

            File::move($file->getPathname(), $targetPath);
            $fixed = true;
        }

        if ($fixed) {
            $this->safeRebuildCache();
        }
    }

    protected function createAssetSymlink(string $appId, string $appPath): void
    {
        $assetsPath = $appPath.'/Assets';
        if (! File::isDirectory($assetsPath)) {
            return;
        }

        $publicPath = config('apps.public_path').'/'.$appId;
        if (! File::isDirectory(dirname($publicPath))) {
            File::makeDirectory(dirname($publicPath), 0755, true);
        }

        if (File::exists($publicPath)) {
            return;
        }

        // Windows 环境下 symlink() 可能不可用，降级为目录复制
        if (function_exists('symlink')) {
            \symlink($assetsPath, $publicPath);
        } else {
            File::copyDirectory($assetsPath, $publicPath);
        }
    }

    protected function removeAssetSymlink(string $appId): void
    {
        $publicPath = config('apps.public_path').'/'.$appId;

        if (\is_link($publicPath)) {
            // Windows 上目录型符号链接需要用 rmdir() 删除
            if (\is_dir($publicPath)) {
                @\rmdir($publicPath);
            } else {
                @\unlink($publicPath);
            }
        } elseif (File::isDirectory($publicPath)) {
            File::deleteDirectory($publicPath);
        }
    }

    /**
     * 安全重建 Laravel 缓存文件（packages.php / services.php）。
     *
     * Windows 环境下 Filesystem::replace() 使用原子 rename()，
     * 可能被杀毒软件或文件锁拦截（code:5 拒绝访问），
     * 导致 services.php 无法生成 → Service Provider 未注册 → view 等Facade不可用 → 连锁崩溃。
     *
     * 策略：
     * 1. 先用 file_put_contents 重建 packages.php（非原子写入，绕过 rename）
     * 2. 再用 package:discover 重建 services.php
     * 3. 如果 package:discover 的 rename 失败，从残留的 .tmp 文件恢复内容
     * 4. 如果 .tmp 文件也不存在，从 bootstrap/providers.php + packages.php 手动构建
     */
    protected function safeRebuildCache(): void
    {
        $cacheDir = base_path('bootstrap/cache');

        // 清理可能残留的 .tmp 文件（Windows 上 rename 失败的产物）
        foreach (glob($cacheDir.'/pac*.tmp') ?: [] as $tmp) {
            @\unlink($tmp);
        }
        foreach (glob($cacheDir.'/ser*.tmp') ?: [] as $tmp) {
            @\unlink($tmp);
        }

        // 清除路由缓存：应用路由在 booted 回调中动态注册，
        // 路由缓存（routes-v7.php）不包含这些动态路由，必须清除
        @\unlink($cacheDir.'/routes-v7.php');

        // 重建 packages.php（PackageManifest）
        // 不使用 PackageManifest::build()，因为它内部调用 write() → Filesystem::replace() → rename() → Windows 上失败
        // 直接复制 build() 的逻辑，用 file_put_contents 写入
        try {
            $files = new \Illuminate\Filesystem\Filesystem();
            $packages = [];

            $installedJson = base_path('vendor/composer/installed.json');
            if ($files->exists($installedJson)) {
                $installed = json_decode($files->get($installedJson), true);
                $packages = $installed['packages'] ?? $installed;
            }

            // 读取 composer.json 的 extra.laravel.dont-discover 配置
            $ignore = [];
            if ($files->exists(base_path('composer.json'))) {
                $composerConfig = json_decode($files->get(base_path('composer.json')), true);
                $ignore = $composerConfig['extra']['laravel']['dont-discover'] ?? [];
            }
            $ignoreAll = in_array('*', $ignore);

            $manifest = (new \Illuminate\Support\Collection($packages))
                ->mapWithKeys(function ($package) {
                    return [\Illuminate\Foundation\PackageManifest::format($package['name']) => $package['extra']['laravel'] ?? []];
                })
                ->each(function ($configuration) use (&$ignore) {
                    $ignore = array_merge($ignore, $configuration['dont-discover'] ?? []);
                })
                ->reject(function ($configuration, $package) use ($ignore, $ignoreAll) {
                    return $ignoreAll || in_array($package, $ignore);
                })
                ->filter()
                ->all();

            @\file_put_contents($cacheDir.'/packages.php', '<?php return '.var_export($manifest, true).';', LOCK_EX);
        } catch (\Throwable) {
            // packages.php 构建失败，Laravel 后续会尝试自行处理
        }

        // 重建 services.php（ProviderRepository）
        // 注意：不预先删除 services.php，让 package:discover 覆盖写入
        // 如果 rename 失败，旧文件仍在，不会导致系统崩溃
        try {
            Artisan::call('package:discover');

            // 验证 artisan 是否成功生成了 services.php
            if (\file_exists($cacheDir.'/services.php')) {
                return;
            }

            // package:discover 的 rename 失败，但 .tmp 文件可能包含正确内容
            $tmpFiles = glob($cacheDir.'/ser*.tmp') ?: [];
            if (!empty($tmpFiles)) {
                $tmpContent = @\file_get_contents($tmpFiles[0]);
                if ($tmpContent !== false && str_contains($tmpContent, 'providers')) {
                    @\file_put_contents($cacheDir.'/services.php', $tmpContent, LOCK_EX);
                    // 清理 .tmp 文件
                    foreach ($tmpFiles as $tmp) {
                        @\unlink($tmp);
                    }

                    return;
                }
            }

            // .tmp 文件也无法恢复，手动构建
            throw new \RuntimeException('package:discover failed, no tmp file available');
        } catch (\Throwable) {
            $this->buildServicesManifest($cacheDir);
        }
    }

    /**
     * 手动构建 services.php 缓存文件。
     *
     * 当 Artisan::call('package:discover') 在 Windows 上因 rename() 失败时，
     * 用此方法直接 file_put_contents 写入，绕过原子 rename。
     *
     * Laravel 11 的 providers 定义在 bootstrap/providers.php（非 config/app.php），
     * 包的额外 providers 定义在 bootstrap/cache/packages.php。
     */
    protected function buildServicesManifest(string $cacheDir): void
    {
        try {
            // Laravel 11: 从 bootstrap/providers.php 读取应用 providers
            $appProviders = \file_exists(base_path('bootstrap/providers.php'))
                ? (array) require base_path('bootstrap/providers.php')
                : [];

            // 从 packages.php 读取包 providers（如果存在）
            $packageProviders = [];
            $packages = \file_exists($cacheDir.'/packages.php')
                ? (array) require $cacheDir.'/packages.php'
                : [];
            foreach ($packages as $package) {
                if (isset($package['providers'])) {
                    $packageProviders = array_merge($packageProviders, (array) $package['providers']);
                }
            }

            $allProviders = array_values(array_unique(array_merge(
                $this->getDefaultLaravelProviders(),
                $appProviders,
                $packageProviders
            )));

            // 构建 manifest：所有 provider 作为 eager 加载（安全兜底）
            $manifest = [
                'providers' => $allProviders,
                'eager' => $allProviders,
                'deferred' => [],
                'when' => [],
            ];

            @\file_put_contents(
                $cacheDir.'/services.php',
                '<?php return '.var_export($manifest, true).';',
                LOCK_EX
            );
        } catch (\Throwable) {
            // 最终兜底：写入 Laravel 核心 providers + AppServiceProvider
            $providers = array_merge($this->getDefaultLaravelProviders(), [
                'App\\Providers\\AppServiceProvider',
            ]);
            $manifest = ['providers' => $providers, 'eager' => $providers, 'deferred' => [], 'when' => []];
            @\file_put_contents(
                $cacheDir.'/services.php',
                '<?php return '.var_export($manifest, true).';',
                LOCK_EX
            );
        }
    }

    /**
     * 获取 Laravel 核心 Service Provider 列表。
     */
    protected function getDefaultLaravelProviders(): array
    {
        return [
            'Illuminate\\Auth\\AuthServiceProvider',
            'Illuminate\\Broadcasting\\BroadcastServiceProvider',
            'Illuminate\\Bus\\BusServiceProvider',
            'Illuminate\\Cache\\CacheServiceProvider',
            'Illuminate\\Foundation\\Providers\\ConsoleSupportServiceProvider',
            'Illuminate\\Concurrency\\ConcurrencyServiceProvider',
            'Illuminate\\Cookie\\CookieServiceProvider',
            'Illuminate\\Database\\DatabaseServiceProvider',
            'Illuminate\\Encryption\\EncryptionServiceProvider',
            'Illuminate\\Filesystem\\FilesystemServiceProvider',
            'Illuminate\\Foundation\\Providers\\FoundationServiceProvider',
            'Illuminate\\Hashing\\HashServiceProvider',
            'Illuminate\\Mail\\MailServiceProvider',
            'Illuminate\\Notifications\\NotificationServiceProvider',
            'Illuminate\\Pagination\\PaginationServiceProvider',
            'Illuminate\\Auth\\Passwords\\PasswordResetServiceProvider',
            'Illuminate\\Pipeline\\PipelineServiceProvider',
            'Illuminate\\Queue\\QueueServiceProvider',
            'Illuminate\\Redis\\RedisServiceProvider',
            'Illuminate\\Session\\SessionServiceProvider',
            'Illuminate\\Translation\\TranslationServiceProvider',
            'Illuminate\\Validation\\ValidationServiceProvider',
            'Illuminate\\View\\ViewServiceProvider',
        ];
    }

    protected function satisfiesVersion(string $current, string $constraint): bool
    {
        $constraint = trim($constraint);
        if (str_starts_with($constraint, '>=')) {
            return version_compare($current, ltrim($constraint, '>= ')) >= 0;
        }
        if (str_starts_with($constraint, '>')) {
            return version_compare($current, ltrim($constraint, '> ')) > 0;
        }
        if (str_starts_with($constraint, '<=')) {
            return version_compare($current, ltrim($constraint, '<= ')) <= 0;
        }
        if (str_starts_with($constraint, '<')) {
            return version_compare($current, ltrim($constraint, '< ')) < 0;
        }

        return version_compare($current, $constraint) >= 0;
    }
}
