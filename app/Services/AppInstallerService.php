<?php

namespace App\Services;

use App\Enums\AppOperation;
use App\Enums\AppStatus;
use App\Enums\Status;
use App\Helpers\AppPathHelper;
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class AppInstallerService
{
    /**
     * 存量单段式 app_id 白名单（旧格式应用，允许全新安装与升级；
     * 清单外的新应用必须使用「开发者标识.应用标识」两段式格式）
     */
    protected const LEGACY_APP_IDS = [
        'appstore',
        'boxcode',
        'cmsprohome',
        'finance',
        'friendlink',
        'onlinepay',
        'payclient',
        'payment',
        'points',
        'unilogin',
        'versionmgr',
        'versionsvr',
    ];

    protected HookManager $hookManager;

    protected AppMarketService $marketService;

    /**
     * 本地应用目录 manifest 名称缓存（app_id 小写 => name），null 表示未扫描
     */
    protected ?array $localAppNameCache = null;

    public function __construct(HookManager $hookManager, AppMarketService $marketService)
    {
        $this->hookManager = $hookManager;
        $this->marketService = $marketService;
    }

    /**
     * 解析应用目录绝对路径
     *
     * 相对路径基于项目根拼接；存量绝对路径当前环境存在则直接使用，
     * 不存在（换服务器残留旧路径）自动回退到项目内标准应用目录。
     */
    protected function resolveAppPath(AppModel $app): string
    {
        return AppPathHelper::appDir($app->path, 'app/Apps/' . app_id_to_class_name($app->app_id));
    }

    public function export(string $appId)
    {
        $app = AppModel::where('app_id', $appId)->first();
        $isInstalled = (bool) $app;

        // 已安装应用：从数据库记录获取路径，版本号从 manifest.json 读取（数据库可能不是最新）
        if ($isInstalled) {
            $appPath = $this->resolveAppPath($app);
            $version = $this->readManifestVersion($appPath);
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

        // 已添加的目录条目缓存，避免重复 addEmptyDir
        $addedDirs = [];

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
            // 硬性排除 .git/，不依赖 .exportignore 是否正确（见 isExcludedFromPackage）
            if ($this->isExcludedFromPackage($relativePath, $excludePatterns)) {
                continue;
            }

            // 添加目录条目，确保 Linux 上 extractTo 能正确创建中间目录
            $dirPath = dirname($relativePath);
            while ($dirPath !== '.' && $dirPath !== '') {
                if (!isset($addedDirs[$dirPath])) {
                    $zip->addEmptyDir($dirPath);
                    $addedDirs[$dirPath] = true;
                }
                $dirPath = dirname($dirPath);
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

    /**
     * 判断相对路径是否应从应用包中排除
     *
     * 硬性排除 .git/（版本库，及其只读对象；无论 .exportignore 是否声明、写法是否正确）；
     * 其余按 .exportignore 规则匹配：目录模式（以 / 结尾）匹配任意层级的同名目录，
     * 文件模式匹配精确文件名。
     *
     * 硬性排除的必要性：.exportignore 写成 `.git`、`.git*` 时会从"目录模式"退化为
     * "文件模式"，一个文件都排不掉且不报错；此兜底确保版本库永不进包
     * （2026-11-26 三个应用事故根因，见常见问题第 21 章）。
     *
     * @param  string[]  $patterns  .exportignore 解析出的模式列表
     */
    protected function isExcludedFromPackage(string $relativePath, array $patterns): bool
    {
        // 硬性排除：版本库目录及其内部所有内容
        // 覆盖根层（.git/config）与任意层级嵌套（Sub/.git/HEAD、PythonAsr/.git/objects/xx）
        if ($relativePath === '.git'
            || str_starts_with($relativePath, '.git/')
            || str_contains($relativePath, '/.git/')) {
            return true;
        }

        foreach ($patterns as $pattern) {
            // 目录模式（以 / 结尾）：匹配路径中任意位置的同名目录
            if (str_ends_with($pattern, '/')) {
                $dirName = rtrim($pattern, '/');
                if (str_starts_with($relativePath, $dirName . '/') || str_contains($relativePath, '/' . $dirName . '/')) {
                    return true;
                }
            } else {
                // 文件模式：匹配精确文件名
                if ($relativePath === $pattern || str_ends_with($relativePath, '/' . $pattern)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * 从应用目录的 manifest.json 读取版本号
     */
    protected function readManifestVersion(string $appPath): string
    {
        $manifestPath = $appPath . '/manifest.json';
        if (! file_exists($manifestPath)) {
            return 'unknown';
        }
        $manifest = json_decode(file_get_contents($manifestPath), true);

        return $manifest['version'] ?? 'unknown';
    }

    public function uploadAndInstall(UploadedFile $file, ?string $targetAppId = null, array $parentMenuIds = []): array
    {
        $packagePath = config('apps.package_path');
        if (! File::isDirectory($packagePath)) {
            File::makeDirectory($packagePath, 0755, true);
        }

        $zipPath = $packagePath.'/'.$file->getClientOriginalName();
        $file->move($packagePath, $file->getClientOriginalName());

        return $this->installFromUploadedZip($zipPath, $targetAppId, $parentMenuIds);
    }

    /**
     * 从已落盘的应用包 zip 执行校验并安装/升级
     *
     * 分片上传（AppPackageChunkUploadService）合并产物的复用入口：zip 已在磁盘
     * 可读路径（通常为 package_path），校验通过后按 manifest 判定安装或升级。
     * 无论成败，包文件一律删除——与单请求上传（uploadAndInstall）语义保持一致。
     */
    public function installFromUploadedZip(string $zipPath, ?string $targetAppId = null, array $parentMenuIds = []): array
    {
        try {
            $validation = $this->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $validation;
            }

            $manifest = $validation['data']['manifest'];

            if ($targetAppId && $manifest['id'] !== $targetAppId) {
                return ApiResponse::error(50002, "应用包不匹配：当前操作的是「{$targetAppId}」应用，但上传的包是「{$manifest['id']}」");
            }

            $wrapperPrefix = $validation['data']['wrapper_prefix'] ?? '';

            $existing = AppModel::where('app_id', $manifest['id'])->first();

            if ($existing) {
                $result = $this->executeUpgrade($existing, $zipPath, $manifest, $wrapperPrefix);
            } else {
                $result = $this->installFromZip($zipPath, $parentMenuIds);
            }
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        }

        return $result;
    }

    public function installFromZip(string $zipPath, array $parentMenuIds = []): array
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

        $formatCheck = $this->checkNewAppIdFormat($manifest);
        if ($formatCheck !== null) {
            return $formatCheck;
        }

        $requireCheck = $this->checkRequirements($manifest);
        if ($requireCheck !== null) {
            return $requireCheck;
        }

        $depCheck = $this->checkDependencies($manifest);
        if ($depCheck !== null) {
            return $depCheck;
        }

        $routeConflictCheck = app(AppRouteConflictDetector::class)
            ->detect((string) $manifest['id'], $manifest, '请先禁用或卸载冲突应用后再安装。');
        if ($routeConflictCheck !== null) {
            return $routeConflictCheck;
        }

        return $this->executeInstall($zipPath, $manifest, $validation['data']['wrapper_prefix'] ?? '', $parentMenuIds);
    }

    public function installFromMarket(string $appId, array $parentMenuIds = []): array
    {
        $marketService = app(AppMarketService::class);
        $zipPath = $marketService->downloadPackage($appId, 'latest');

        try {
            $result = $this->installFromZip($zipPath, $parentMenuIds);
        } finally {
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        }

        return $result;
    }

    public function installFromLocal(string $appId, array $parentMenuIds = []): array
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

        $formatCheck = $this->checkNewAppIdFormat($manifest);
        if ($formatCheck !== null) {
            return $formatCheck;
        }

        $requireCheck = $this->checkRequirements($manifest);
        if ($requireCheck !== null) {
            return $requireCheck;
        }

        $depCheck = $this->checkDependencies($manifest);
        if ($depCheck !== null) {
            return $depCheck;
        }

        $routeConflictCheck = app(AppRouteConflictDetector::class)
            ->detect((string) $manifest['id'], $manifest, '请先禁用或卸载冲突应用后再安装。');
        if ($routeConflictCheck !== null) {
            return $routeConflictCheck;
        }

        return $this->executeLocalInstall($appPath, $manifest, $parentMenuIds);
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

        // 断点续传:前端分步下载完成的包直接复用(ZIP 校验通过才跳过下载),
        // 未命中(旧前端、回退场景)走原整体下载逻辑,行为与改造前一致
        $zipPath = "{$marketService->packageZipPath($appId, $targetVersion)}";
        if (! $marketService->hasValidCachedPackage($zipPath)) {
            $zipPath = $marketService->downloadPackage($appId, $targetVersion);
        }

        try {
            $validation = $this->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $validation;
            }

            $newManifest = $validation['data']['manifest'];

            return $this->executeUpgrade($app, $zipPath, $newManifest, $validation['data']['wrapper_prefix'] ?? '');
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

        try {
            // 安全校验：拒绝路径穿越与绝对路径条目，防止解压逃逸
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($name === '' || $name === '..'
                    || str_starts_with($name, '../')
                    || str_contains($name, '/../')
                    || str_starts_with($name, '/')
                    || preg_match('#^[a-zA-Z]:#', $name)) {
                    return ApiResponse::error(50001, "应用包包含非法路径条目：{$name}");
                }
            }

            // manifest.json 位置解析：必须位于根目录，兼容单一顶层目录包装的包
            $wrapperPrefix = '';
            $manifestContent = $zip->getFromName('manifest.json');

            if ($manifestContent === false) {
                $topLevels = [];
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                    $top = strtok($name, '/');
                    if ($top === false || $top === '' || $top === '.') {
                        continue;
                    }
                    // 跳过打包工具产生的元数据目录
                    if (str_starts_with($top, '__MACOSX')) {
                        continue;
                    }
                    $topLevels[$top] = true;
                }

                if (count($topLevels) === 1) {
                    $candidate = array_key_first($topLevels);
                    $innerManifest = $zip->getFromName($candidate.'/manifest.json');
                    if ($innerManifest !== false) {
                        $wrapperPrefix = $candidate;
                        $manifestContent = $innerManifest;
                    }
                }
            }

            if ($manifestContent === false) {
                return ApiResponse::error(50002, '应用包缺少 manifest.json（必须位于压缩包根目录）');
            }

            $manifest = json_decode($manifestContent, true);
            if (! $manifest || ! is_array($manifest)) {
                return ApiResponse::error(50002, 'manifest.json 格式错误');
            }

            $manifestValidation = $this->validateManifest($manifest);
            if ($manifestValidation !== null) {
                return $manifestValidation;
            }

            $structureValidation = $this->validatePackageStructure($zip, $manifest, $wrapperPrefix);
            if ($structureValidation !== null) {
                return $structureValidation;
            }

            return ApiResponse::success([
                'manifest' => $manifest,
                'wrapper_prefix' => $wrapperPrefix,
            ], '验证通过');
        } finally {
            $zip->close();
        }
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

        if (strlen($manifest['id']) > 64) {
            return ApiResponse::error(50002, '应用ID过长，不允许超过 64 字符');
        }

        if (! preg_match('/^\d+\.\d+\.\d+/', $manifest['version'])) {
            return ApiResponse::error(50002, '版本号格式无效，需遵循语义化版本规范');
        }

        // providers：非空字符串数组
        if (! is_array($manifest['providers'])) {
            return ApiResponse::error(50002, 'manifest.json 的 providers 字段必须为数组');
        }
        foreach ($manifest['providers'] as $provider) {
            if (! is_string($provider) || trim($provider) === '') {
                return ApiResponse::error(50002, 'manifest.json 的 providers 数组中存在无效的类名');
            }
        }

        // 可选数组字段类型校验
        $arrayFields = ['menus', 'user_menus', 'home_menus', 'config_groups', 'permissions', 'runtime_files'];
        foreach ($arrayFields as $field) {
            if (isset($manifest[$field]) && ! is_array($manifest[$field])) {
                return ApiResponse::error(50002, "manifest.json 的 {$field} 字段必须为数组");
            }
        }

        if (isset($manifest['home_routes']) && ! is_array($manifest['home_routes'])) {
            return ApiResponse::error(50002, 'manifest.json 的 home_routes 字段必须为对象（路由路径 => 中文名称）');
        }

        if (isset($manifest['require']) && ! is_array($manifest['require'])) {
            return ApiResponse::error(50002, 'manifest.json 的 require 字段必须为对象');
        }

        if (isset($manifest['hooks']) && (! is_string($manifest['hooks']) || trim($manifest['hooks']) === '')) {
            return ApiResponse::error(50002, 'manifest.json 的 hooks 字段必须为非空字符串');
        }

        if (isset($manifest['install']) && (! is_string($manifest['install']) || trim($manifest['install']) === '')) {
            return ApiResponse::error(50002, 'manifest.json 的 install 字段必须为非空字符串');
        }

        // dependencies 结构校验
        if (isset($manifest['dependencies'])) {
            if (! is_array($manifest['dependencies'])) {
                return ApiResponse::error(50002, 'manifest.json 的 dependencies 字段必须为对象');
            }
            if (isset($manifest['dependencies']['app_ids'])) {
                if (! is_array($manifest['dependencies']['app_ids'])) {
                    return ApiResponse::error(50002, 'manifest.json 的 dependencies.app_ids 字段必须为数组');
                }
                foreach ($manifest['dependencies']['app_ids'] as $depId) {
                    if (! is_string($depId) || $depId === '') {
                        return ApiResponse::error(50002, 'manifest.json 的 dependencies.app_ids 中存在无效的应用ID');
                    }
                }
            }
            if (isset($manifest['dependencies']['versions']) && ! is_array($manifest['dependencies']['versions'])) {
                return ApiResponse::error(50002, 'manifest.json 的 dependencies.versions 字段必须为对象');
            }
        }

        return null;
    }

    /**
     * 校验应用包内部结构是否符合标准应用规范（参考 docs/规则技能包/rules/CmsPro-v5-应用开发文档.md）。
     *
     * - manifest 中声明的 providers / hooks / install 类文件必须存在于包内
     * - Provider 类命名空间必须以 App\Apps\{目录名} 开头，目录名由
     *   app_id_to_class_name(app_id) 精确生成，大小写必须完全一致
     *   （Linux 大小写敏感，不一致会导致 Laravel 启动失败、全站 500）
     */
    protected function validatePackageStructure(ZipArchive $zip, array $manifest, string $wrapperPrefix): ?array
    {
        $prefix = $wrapperPrefix !== '' ? $wrapperPrefix.'/' : '';
        $dirName = app_id_to_class_name($manifest['id']);

        foreach ($manifest['providers'] as $provider) {
            $relativePath = str_replace('\\', '/', trim($provider)).'.php';
            $content = $zip->getFromName($prefix.$relativePath);

            if ($content === false) {
                $content = $this->findZipFileBySuffix($zip, $prefix, $relativePath);
            }

            if ($content === false) {
                return ApiResponse::error(50002, "应用包缺少服务提供者文件：{$relativePath}");
            }

            $expectedNamespace = 'App\\\\Apps\\\\'.preg_quote($dirName, '/');
            if (! preg_match('/namespace\s+'.$expectedNamespace.'(\\\\[A-Za-z0-9_]+)*\s*;/', $content)) {
                return ApiResponse::error(
                    50002,
                    "{$relativePath} 的命名空间声明与目录名不一致：必须位于 App\\Apps\\{$dirName} 命名空间下。" .
                    '目录名由 app_id 通过 app_id_to_class_name() 精确生成，严禁手动调整大小写；' .
                    '不一致在 Linux 大小写敏感文件系统上会导致 Laravel 启动失败（全站 500）'
                );
            }
        }

        // hooks：声明了则类文件必须存在
        if (! empty($manifest['hooks'])) {
            $hooksPath = str_replace('\\', '/', trim($manifest['hooks'])).'.php';
            if ($zip->getFromName($prefix.$hooksPath) === false
                && $this->findZipFileBySuffix($zip, $prefix, $hooksPath) === false) {
                return ApiResponse::error(50002, "应用包缺少 Hooks 类文件：{$hooksPath}");
            }
        }

        // install：显式声明了非默认类名则类文件必须存在（默认 Install.php 可选）
        if (! empty($manifest['install']) && $manifest['install'] !== 'Install') {
            $installPath = str_replace('\\', '/', trim($manifest['install'])).'.php';
            if ($zip->getFromName($prefix.$installPath) === false
                && $this->findZipFileBySuffix($zip, $prefix, $installPath) === false) {
                return ApiResponse::error(50002, "应用包缺少安装脚本类文件：{$installPath}");
            }
        }

        return null;
    }

    /**
     * 在包内按声明路径定位文件，找不到时按路径后缀模糊匹配
     * （兼容 providers 声明了子命名空间、文件实际位于子目录的情况）。
     */
    protected function findZipFileBySuffix(ZipArchive $zip, string $prefix, string $relativePath): string|false
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
            }
            if ($name === $relativePath || str_ends_with($name, '/'.$relativePath)) {
                return (string) $zip->getFromIndex($i);
            }
        }

        return false;
    }

    /**
     * 新应用（本地无安装记录）app_id 强制使用「开发者标识.应用标识」两段式格式。
     * 存量单段式旧版应用以 LEGACY_APP_IDS 白名单放行，白名单外一律拒绝。
     */
    protected function checkNewAppIdFormat(array $manifest): ?array
    {
        if (str_contains($manifest['id'], '.')) {
            return null;
        }

        if (in_array(strtolower($manifest['id']), self::LEGACY_APP_IDS, true)) {
            return null;
        }

        return ApiResponse::error(
            50002,
            "新应用 app_id 必须采用「开发者标识.应用标识」两段式格式（如 cmspro.{$manifest['id']}），" .
            "单段式「{$manifest['id']}」仅限存量应用升级使用"
        );
    }

    /**
     * 解除应用包顶层包装目录。
     *
     * 部分打包工具会把应用文件放进一个顶层目录（如 MyPlugin/manifest.json），
     * 直接解压到应用根目录会导致系统按标准布局加载失败。
     * 解压后将包装目录内容上移到应用根目录，再删除包装目录。
     */
    protected function stripPackageWrapper(string $appPath, string $wrapperPrefix): void
    {
        $wrapperPrefix = trim($wrapperPrefix, '/');
        if ($wrapperPrefix === '') {
            return;
        }

        $innerPath = $appPath.'/'.$wrapperPrefix;
        if (! File::isDirectory($innerPath)) {
            return;
        }

        File::copyDirectory($innerPath, $appPath);
        File::deleteDirectory($innerPath);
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

        // 收集全部缺失/未启用依赖（原实现遇到第一个即中断返回，前端无法在错误弹窗
        // 提供「安装依赖」按钮并弹出完整依赖列表）；错误响应附带结构化 data，
        // 传统后台只展示 message 不受影响，安装成功路径零改动
        $missing = [];
        $disabled = [];
        foreach ($deps as $depAppId) {
            $depApp = AppModel::where('app_id', $depAppId)->first();

            if (! $depApp) {
                $missing[] = ['app_id' => $depAppId, 'name' => $this->resolveAppDisplayName($depAppId)];
                continue;
            }

            if ($depApp->status !== AppStatus::ENABLED) {
                $disabled[] = ['app_id' => $depAppId, 'name' => $depApp->name ?: $depAppId];
            }
        }

        if (! empty($missing)) {
            $names = implode('、', array_column($missing, 'name'));

            return ApiResponse::error(
                50004,
                "依赖应用「{$names}」未安装，请到应用市场搜索「{$names}」安装并启用后重试",
                ['missing_apps' => $missing, 'disabled_apps' => $disabled]
            );
        }

        if (! empty($disabled)) {
            $names = implode('、', array_column($disabled, 'name'));

            return ApiResponse::error(
                50017,
                "依赖应用「{$names}」已安装但未启用，请先在「应用管理」中启用后重试",
                ['missing_apps' => [], 'disabled_apps' => $disabled]
            );
        }

        return null;
    }

    /**
     * 安装前依赖预检（2.1.164 安装进度可视化）
     *
     * 在真正执行安装前独立校验依赖：前端「下载应用包 → 检查依赖应用 → 执行安装」
     * 分步链路的第二阶段调用本方法，依赖缺失/未启用时提前拿到结构化清单并引导处理，
     * 避免下载完成后才在安装请求内失败。市场应用传缓存包路径（包内解析 manifest），
     * 本地应用传 null 按本地应用目录读取。
     *
     * @param  string      $appId   应用 ID
     * @param  string|null $zipPath 市场缓存包路径（null 时走本地应用目录）
     * @return array ApiResponse（0 通过 / 50004 缺失依赖 / 50017 未启用依赖，附结构化清单）
     */
    public function previewDependencies(string $appId, ?string $zipPath = null): array
    {
        if ($zipPath !== null) {
            if (! is_file($zipPath)) {
                return ApiResponse::error(50013, '应用包缓存不存在，请重新执行下载阶段');
            }

            $validation = $this->validatePackage($zipPath);
            if ($validation['code'] !== 0) {
                return $validation;
            }

            $manifest = $validation['data']['manifest'];
        } else {
            $manifestPath = app_path('Apps') . '/' . app_id_to_class_name($appId) . '/manifest.json';
            if (! is_file($manifestPath)) {
                return ApiResponse::error(50002, '应用缺少 manifest.json 文件');
            }

            $manifest = json_decode((string) file_get_contents($manifestPath), true);
            if (! is_array($manifest)) {
                return ApiResponse::error(50002, 'manifest.json 格式错误');
            }
        }

        $depCheck = $this->checkDependencies($manifest);
        if ($depCheck !== null) {
            return $depCheck;
        }

        return ApiResponse::success(null, '依赖检查通过');
    }

    /**
     * 解析依赖应用的展示名称，用于错误提示（如「友情链接」而非 friendlink）。
     *
     * 解析顺序：数据库已安装记录 → 本地应用目录 manifest.json → 应用市场
     * 搜索（app_id 不区分大小写精确匹配）→ 回退返回 app_id 本身。
     * 任何一环失败都不阻断安装校验流程。
     */
    protected function resolveAppDisplayName(string $appId): string
    {
        // 1. 数据库已安装记录
        $name = AppModel::where('app_id', $appId)->value('name');
        if (is_string($name) && $name !== '') {
            return $name;
        }

        // 2. 本地应用目录（已下载未安装的应用），实例级缓存扫描结果
        if ($this->localAppNameCache === null) {
            $this->localAppNameCache = [];
            $appsPath = app_path('Apps');
            foreach (scandir($appsPath) ?: [] as $dir) {
                if ($dir === '.' || $dir === '..') {
                    continue;
                }
                $manifestPath = $appsPath.DIRECTORY_SEPARATOR.$dir.DIRECTORY_SEPARATOR.'manifest.json';
                if (! is_file($manifestPath)) {
                    continue;
                }
                $manifest = json_decode((string) file_get_contents($manifestPath), true);
                if (! empty($manifest['id']) && ! empty($manifest['name']) && is_string($manifest['name'])) {
                    $this->localAppNameCache[strtolower($manifest['id'])] = $manifest['name'];
                }
            }
        }
        if (isset($this->localAppNameCache[strtolower($appId)])) {
            return $this->localAppNameCache[strtolower($appId)];
        }

        // 3. 应用市场
        $marketName = $this->resolveAppNameFromMarket($appId);
        if ($marketName !== null) {
            return $marketName;
        }

        // 4. 回退：显示 app_id
        return $appId;
    }

    /**
     * 通过应用市场搜索接口解析依赖应用名称。
     *
     * 市场端 app_id 大小写可能与 manifest 声明不一致（如 Friendlink vs
     * friendlink），因此按 app_id 不区分大小写精确匹配，避免关键词
     * 命中名称相似的其他应用。市场不可达或未启用时返回 null。
     */
    protected function resolveAppNameFromMarket(string $appId): ?string
    {
        if (! config('apps.market.enabled')) {
            return null;
        }

        try {
            $result = $this->marketService->getApps([
                'page' => 1,
                'per_page' => 10,
                'keyword' => $appId,
                'sort' => 'updated',
                'order' => 'desc',
            ]);

            if (($result['code'] ?? 1) !== 0) {
                return null;
            }

            foreach ($result['data']['items'] ?? [] as $item) {
                if (strcasecmp((string) ($item['app_id'] ?? ''), $appId) === 0
                    && ! empty($item['name']) && is_string($item['name'])) {
                    return $item['name'];
                }
            }
        } catch (\Throwable) {
            // 市场服务异常不影响安装校验流程
        }

        return null;
    }

    protected function executeLocalInstall(string $appPath, array $manifest, array $parentMenuIds = []): array
    {
        $appId = $manifest['id'];
        $operatorId = auth('admin')->id();

        try {
            $this->safeRebuildCache();

            $this->runMigrations($appPath);

            // 安装脚本移到事务外执行：脚本内可能包含 DDL（如论坛创建金币积分类型会
            // ALTER TABLE 加余额列），MySQL 的 DDL 会隐式提交当前事务，导致后续
            // DB::commit() 抛出 "There is no active transaction" 并误清全部迁移表。
            // 脚本写入的数据若安装失败，由 rollbackMigrations 删表兜底清理。
            if (File::exists($appPath . '/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'install');
            }
        } catch (\Throwable $e) {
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

        try {
            DB::beginTransaction();

            // 记录用户选择的各终端顶级菜单挂载位置，持久化到 manifest 供升级时复用
            // （_parent_menu_id 为 admin 终端旧字段，保留以兼容旧数据读取）
            $manifest['_parent_menu_ids'] = $parentMenuIds;
            $manifest['_parent_menu_id'] = $parentMenuIds['admin'] ?? null;

            $this->registerMenus($manifest);

            $this->registerConfigGroups($manifest);

            $this->registerPermissions($manifest);

            AppModel::create([
                'app_id' => $appId,
                'name' => $manifest['name'],
                'description' => $manifest['description'] ?? null,
                'version' => $manifest['version'],
                'author' => $manifest['author'] ?? null,
                'forum_url' => $manifest['forum_url'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $manifest['icon'] ?? null),
                'path' => AppPathHelper::toAppDirRelative($appPath),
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

        // 安装后脚本（角色权限/菜单分配等）移到事务提交后执行：
        // 同样规避脚本内 DDL 隐式提交事务的问题；此时安装主体已成功，
        // 脚本失败仅记录日志不阻断安装，权限可在后台手动补救。
        if (File::exists($appPath . '/Install.php')) {
            try {
                $this->runInstallScript($appPath, $manifest, 'postInstall');
            } catch (\Throwable $e) {
                Log::error('应用安装后脚本执行失败（不影响安装结果）', [
                    'app' => $appId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->createAssetSymlink($appId, $appPath);

        // 图标静态化：安装完成后立即复制到 public/app-icons，桌面/应用列表改用静态 URL
        $this->syncAppIcon($appId);

        $this->hookManager->doAction('app.installed', $appId);

        return ApiResponse::success(null, '应用安装成功');
    }

    /**
     * 逐条目解压，跳过 Bin/ 与 storage/ 运行时条目。
     *
     * 面板侧（Go，root）部署应用时本就跳过 Bin、保留目标机运行时文件（deployAppPackage）；
     * Web 侧此前用 extractTo 全量解压，老包/第三方包若带了 Bin/local-service.version、
     * storage/local_service_config.json 这类运行时文件，目标是 root 属主，www 解压直接
     * Permission denied，且一旦成功还会用构建机的端口/auth_token 覆盖目标机配置。
     * 这里与面板行为对齐：这两类条目一律跳过，其余照常落盘。
     */
    protected function extractZipSkippingRuntime(ZipArchive $zip, string $appPath, string $wrapperPrefix = ''): bool
    {
        $wrapper = trim(str_replace('\\', '/', $wrapperPrefix), '/');
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || $name === '') {
                continue;
            }
            $normalized = ltrim(str_replace('\\', '/', $name), './');
            // 带包装目录的包：条目在 {wrapper}/ 下，剥掉后按应用根相对路径判断
            if ($wrapper !== '' && str_starts_with($normalized, $wrapper.'/')) {
                $normalized = substr($normalized, strlen($wrapper) + 1);
            }
            $skip = false;
            foreach (['Bin/', 'storage/'] as $prefix) {
                if (str_starts_with($normalized, $prefix)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }
            if (!$zip->extractTo($appPath, [$name])) {
                return false;
            }
        }

        return true;
    }

    protected function executeInstall(string $zipPath, array $manifest, string $wrapperPrefix = '', array $parentMenuIds = []): array
    {
        $appId = $manifest['id'];
        $appPath = config('apps.path').'/'.app_id_to_class_name($appId);
        $operatorId = auth('admin')->id();

        try {
            $zip = new ZipArchive;
            $zip->open($zipPath);
            if (!$this->extractZipSkippingRuntime($zip, $appPath, $wrapperPrefix)) {
                $zip->close();
                throw new \RuntimeException('ZIP 解压失败，请检查目录权限');
            }
            $zip->close();

            // 兼容带顶层包装目录的包：解压后上移内容到应用根目录
            $this->stripPackageWrapper($appPath, $wrapperPrefix);

            $this->fixExtractedPaths($appPath);

            $this->safeRebuildCache();

            $this->runMigrations($appPath);

            // 安装脚本移到事务外执行：脚本内可能包含 DDL，MySQL 的 DDL 会隐式提交
            // 当前事务，导致后续 DB::commit() 抛出 "There is no active transaction"。
            // 脚本写入的数据若安装失败，由 rollbackMigrations 删表兜底清理。
            if (File::exists($appPath.'/Install.php')) {
                $this->runInstallScript($appPath, $manifest, 'install');
            }
        } catch (\Throwable $e) {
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

        try {
            DB::beginTransaction();

            // 记录用户选择的各终端顶级菜单挂载位置，持久化到 manifest 供升级时复用
            // （_parent_menu_id 为 admin 终端旧字段，保留以兼容旧数据读取）
            $manifest['_parent_menu_ids'] = $parentMenuIds;
            $manifest['_parent_menu_id'] = $parentMenuIds['admin'] ?? null;

            $this->registerMenus($manifest);

            $this->registerConfigGroups($manifest);

            $this->registerPermissions($manifest);

            AppModel::create([
                'app_id' => $appId,
                'name' => $manifest['name'],
                'description' => $manifest['description'] ?? null,
                'version' => $manifest['version'],
                'author' => $manifest['author'] ?? null,
                'forum_url' => $manifest['forum_url'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $manifest['icon'] ?? null),
                'path' => AppPathHelper::toAppDirRelative($appPath),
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

        // 安装后脚本（角色权限/菜单分配等）移到事务提交后执行：
        // 同样规避脚本内 DDL 隐式提交事务的问题；此时安装主体已成功，
        // 脚本失败仅记录日志不阻断安装，权限可在后台手动补救。
        if (File::exists($appPath.'/Install.php')) {
            try {
                $this->runInstallScript($appPath, $manifest, 'postInstall');
            } catch (\Throwable $e) {
                Log::error('应用安装后脚本执行失败（不影响安装结果）', [
                    'app' => $appId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->createAssetSymlink($appId, $appPath);

        // 图标静态化：安装完成后立即复制到 public/app-icons，桌面/应用列表改用静态 URL
        $this->syncAppIcon($appId);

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

        // 图标静态化：卸载后清理 public/app-icons 中的对应文件
        $this->removeAppIcon($appId);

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

        // 图标静态化：删除未安装应用的文件时一并清理遗留静态图标
        $this->removeAppIcon($appId);

        File::deleteDirectory($appDir);

        // 清除缓存：应用目录已删除，缓存中仍有该应用的注册信息
        $this->safeRebuildCache();

        return ApiResponse::success(null, '应用删除成功');
    }

    /**
     * 升级前备份菜单和角色关联数据。
     *
     * 备份位置：storage/app/backups/menu_upgrade_<timestamp>_<appId>/
     * 备份内容：admin_menus.json、admin_role_menus.json（仅当前应用）
     *
     * 失败时仅记录 warning，不阻断升级流程。
     */
    protected function backupMenusBeforeUpgrade(string $appId): void
    {
        try {
            $backupDir = storage_path('app/backups/menu_upgrade_' . date('Ymd_His') . '_' . str_replace('.', '_', $appId));
            if (!File::isDirectory($backupDir)) {
                File::makeDirectory($backupDir, 0755, true);
            }

            $menus = AdminMenu::where('app_id', $appId)->get();
            file_put_contents(
                $backupDir . '/admin_menus.json',
                $menus->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );

            $menuIds = $menus->pluck('id')->all();
            $roleMenus = DB::table('admin_role_menus')->whereIn('menu_id', $menuIds)->get();
            file_put_contents(
                $backupDir . '/admin_role_menus.json',
                $roleMenus->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            );

            \Log::info("菜单备份已保存到 {$backupDir}", ['app_id' => $appId, 'menu_count' => $menus->count()]);
        } catch (\Throwable $e) {
            \Log::warning("菜单备份失败：{$e->getMessage()}", ['app_id' => $appId]);
        }
    }

    protected function executeUpgrade(AppModel $app, string $zipPath, array $newManifest, string $wrapperPrefix = ''): array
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
            if (!$this->extractZipSkippingRuntime($zip, $appPath, $wrapperPrefix)) {
                $zip->close();
                throw new \RuntimeException('ZIP 解压失败，请检查目录权限');
            }
            $zip->close();

            // 兼容带顶层包装目录的包：解压后上移内容到应用根目录
            $this->stripPackageWrapper($appPath, $wrapperPrefix);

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

        // 升级前备份菜单数据，作为兜底回滚方案
        $this->backupMenusBeforeUpgrade($appId);

        try {
            DB::beginTransaction();

            if (File::exists($appPath.'/Install.php')) {
                $this->runInstallScript($appPath, $newManifest, 'upgrade', $oldVersion, $newVersion);
            }

            $menuChanges = $this->updateMenus($app, $newManifest);
            $this->updatePermissions($app, $newManifest);
            $this->registerConfigGroups($newManifest, $app);

            // 延续已持久化的顶级菜单挂载位置，避免升级覆盖 manifest 时丢失
            // （兼容旧版仅存 _parent_menu_id 单 admin 字段的数据）
            $parentMenuIds = $newManifest['_parent_menu_ids'] ?? $app->manifest['_parent_menu_ids'] ?? null;
            if (! is_array($parentMenuIds)) {
                $legacyAdminId = $newManifest['_parent_menu_id'] ?? $app->manifest['_parent_menu_id'] ?? null;
                $parentMenuIds = $legacyAdminId !== null ? ['admin' => $legacyAdminId] : [];
            }
            $newManifest['_parent_menu_ids'] = $parentMenuIds;
            $newManifest['_parent_menu_id'] = $parentMenuIds['admin'] ?? null;

            $app->update([
                'name' => $newManifest['name'],
                'description' => $newManifest['description'] ?? null,
                'version' => $newVersion,
                'author' => $newManifest['author'] ?? null,
                'forum_url' => $newManifest['forum_url'] ?? null,
                'icon' => $this->resolveAppIcon($appId, $newManifest['icon'] ?? null, $app->icon),
                'manifest' => $newManifest,
            ]);

            // 统计角色关联保留数
            $roleAssociationsPreserved = AdminRoleMenu::whereIn('menu_id', function ($query) use ($appId) {
                $query->select('id')->from('admin_menus')->where('app_id', $appId);
            })->count();

            AppOperationLog::create([
                'app_id' => $appId,
                'operation' => AppOperation::UPGRADE->value,
                'version_from' => $oldVersion,
                'version_to' => $newVersion,
                'operator_id' => $operatorId,
                'result' => 1,
                'detail' => [
                    'menu_changes' => $menuChanges,
                    'role_associations_preserved' => $roleAssociationsPreserved,
                ],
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

        // 图标静态化：升级包可能替换图标（含 svg/png 扩展名切换），提交后同步一次
        $this->syncAppIcon($appId);

        $this->hookManager->doAction('app.upgraded', $appId, $oldVersion, $newVersion);

        // 升级后刷新新版本的更新检查缓存，确保「有更新」徽标/在线升级按钮状态正确
        // （单步升级后若仍存在更高版本，has_update 应保持为 true，直至升级到最新版）
        $this->marketService->checkAppUpdate($appId, $newVersion);

        // 失效「检查更新」聚合结果缓存（check-updates lazy 模式缓存 24h）：
        // 否则升级完成后刷新页面，应用更新列表仍显示刚升级的应用，引起误会
        Cache::forget('app_update_last_check');
        Cache::forget('app_update_last_result');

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

        // 修改列定义（->change()）的迁移不能用「列存在」判断是否已应用：
        // 列存在不代表定义已变更（如 varchar(10) → varchar(20) 扩容），
        // 误判会把改列迁移登记为已执行并跳过，导致部署后表结构不更新。
        // 此类迁移交由 Artisan 真正执行（up() 的 hasTable/hasColumn 守卫保证幂等）。
        if (str_contains($content, '->change(')) {
            return false;
        }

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

    /**
     * 将 path 转换为 slug 化的 code。
     *
     * 规则：
     * 1. 去掉 query string（? 之后的部分）
     * 2. 去掉首尾斜杠
     * 3. 小写化
     * 4. 非 [a-z0-9] 字符替换为下划线
     * 5. 去除连续下划线
     * 6. 去除首尾下划线
     *
     * 特殊场景：
     * - null 或空字符串 → 'root'
     * - '/' → 'home'
     */
    protected function slugifyPath(?string $path): string
    {
        if ($path === null || $path === '') {
            return 'root';
        }
        if ($path === '/') {
            return 'home';
        }
        // 去掉 query string
        $path = preg_replace('/\?.*$/', '', $path);
        $slug = strtolower(trim($path, '/'));
        $slug = preg_replace('/[^a-z0-9]+/', '_', $slug);
        $slug = trim($slug, '_');
        if ($slug === '') {
            return 'root';
        }
        // 数据库字段 VARCHAR(100)，截断到 100 字符防止写入失败
        return substr($slug, 0, 100);
    }

    /**
     * 解析菜单项的 code：优先 manifest.code，否则按 path slug 化。
     *
     * 校验规则：
     * - 正则 ^[a-z][a-z0-9_]*$
     * - 长度 ≤ 80
     *
     * path 为空时（顶级分组菜单），按 app_id + terminalType slug 化生成。
     * 非法 code 记录 warning 日志并回退到 path slug 化。
     */
    protected function resolveMenuCode(array $menuData, string $appId, string $terminalType): string
    {
        $manifestCode = $menuData['code'] ?? '';
        $path = $menuData['path'] ?? '';

        if (!empty($manifestCode)) {
            // 校验 manifest.code 合法性
            if (preg_match('/^[a-z][a-z0-9_]{0,79}$/', $manifestCode)) {
                return $manifestCode;
            }
            \Log::warning(
                sprintf(
                    '应用 %s 菜单 code "%s" 不符合规范（仅小写字母数字下划线，长度≤80），回退到 path slug 化',
                    $appId,
                    $manifestCode
                ),
                ['path' => $path]
            );
        }

        $slug = $this->slugifyPath($path);

        // path 为空时（顶级分组菜单），按 app_id + terminalType slug 化生成
        if ($slug === 'root') {
            $fallback = $appId . '_' . $terminalType;
            $fallback = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $fallback));
            $fallback = trim($fallback, '_');
            return $fallback ?: 'root';
        }

        return $slug;
    }

    /**
     * 按 code 优先、path 兜底的策略查找或创建菜单。
     *
     * 匹配优先级：
     * 1. (app_id, code, terminal_type) 命中 → 更新属性，保留 ID 和角色关联
     * 2. (app_id, path, terminal_type) 兜底命中 → 更新属性 + 回写 code，保留 ID 和角色关联
     * 3. 都未命中 → 新建菜单
     *
     * @return array{0: AdminMenu, 1: string} 返回 [菜单对象, 动作] 动作为 created/updated/unchanged
     */
    protected function upsertMenuByCode(
        array $data,
        ?int $parentId,
        string $appId,
        string $terminalType,
        Status $defaultStatus
    ): array {
        $code = $this->resolveMenuCode($data, $appId, $terminalType);
        $path = $data['path'] ?? '';
        $parentId = $parentId ?? 0;

        // 判断 manifest 是否显式声明了 code
        // 无 code 时由 slugifyPath 兜底生成，需加 parent_id 条件防止不同层级碰撞（兼容旧版应用）
        $hasManifestCode = !empty($data['code']);

        // 第一优先级：按 (app_id, code, terminal_type) 查找
        // 兜底 code 时加 parent_id，与旧版 (app_id, path, parent_id, terminal_type) 行为一致
        $query = AdminMenu::where('app_id', $appId)
            ->where('code', $code)
            ->where('terminal_type', $terminalType);
        if (!$hasManifestCode) {
            $query->where('parent_id', $parentId);
        }
        $menu = $query->first();

        // 第二优先级（兜底）：按 (app_id, path, terminal_type) 查找
        // 同样，无显式 code 时加 parent_id 防碰撞
        if (!$menu && $path !== '') {
            $query = AdminMenu::where('app_id', $appId)
                ->where('path', $path)
                ->where('terminal_type', $terminalType);
            if (!$hasManifestCode) {
                $query->where('parent_id', $parentId);
            }
            $menu = $query->first();
        }

        // manifest 声明的属性：升级时会更新这些字段
        $manifestAttributes = [
            'name' => $data['title'],
            'icon' => $data['icon'] ?? '',
            'path' => $path,
            'app_id' => $appId,
            'code' => $code,
        ];

        // 打开方式：仅当 manifest 显式声明合法值时才纳入同步（新建写入；升级时一并更新）
        // 未声明时保留数据库现有值，避免覆盖管理员在菜单管理中手动调整的打开方式
        $updatableFields = ['name', 'icon', 'path', 'code'];
        if (!empty($data['open_type']) && in_array($data['open_type'], ['_iframe', '_component', '_blank', '_layer'], true)) {
            $manifestAttributes['open_type'] = $data['open_type'];
            $updatableFields[] = 'open_type';
        }

        if (!$menu) {
            // 新建菜单：使用 manifest 中的 parent_id 和 sort
            $menu = AdminMenu::create(array_merge($manifestAttributes, [
                'parent_id' => $parentId,
                'sort' => $data['order'] ?? 0,
                'type' => isset($data['children']) ? 1 : 2,
                'visible' => 1,
                'status' => $defaultStatus,
                'terminal_type' => $terminalType,
            ]));
            return [$menu, 'created'];
        }

        // 更新现有菜单：保留 parent_id、sort、visible、status、type、terminal_type
        // 这些字段可能已被用户手动调整（如移动到其他分类、调整顺序、隐藏、禁用），
        // 升级时不应覆盖。只更新 manifest 声明的属性（name/icon/path/code，声明 open_type 时含之）。
        $changed = false;
        foreach ($updatableFields as $field) {
            if ($menu->{$field} !== $manifestAttributes[$field]) {
                $changed = true;
                break;
            }
        }

        if ($changed) {
            $menu->update($manifestAttributes);
            return [$menu, 'updated'];
        }

        return [$menu, 'unchanged'];
    }

    /**
     * 删除数据库中 (app_id, terminal_type) 下不在 code 集合中的菜单。
     * 同步清理 admin_role_menus 关联和子菜单。
     *
     * @param string $appId 应用 ID
     * @param string $terminalType 终端类型（admin/user/home）
     * @param array<int,string> $validCodes 新 manifest 中所有合法 code
     * @return array<int,array{code:string,path:string}> 已删除的菜单列表
     */
    protected function pruneMenusByCode(string $appId, string $terminalType, array $validCodes): array
    {
        $deleted = [];

        AdminMenu::where('app_id', $appId)
            ->where('terminal_type', $terminalType)
            ->whereNotIn('code', $validCodes)
            ->each(function ($menu) use (&$deleted) {
                // 处理子菜单：区分 manifest 管理的和用户手动添加的
                // code 为 null 的子菜单是用户手动添加的，不应删除，改为提升为顶级菜单
                AdminMenu::where('parent_id', $menu->id)
                    ->whereNull('code')
                    ->update(['parent_id' => 0]);

                // code 不为 null 的子菜单属于 manifest 管理，一并清理
                AdminMenu::where('parent_id', $menu->id)
                    ->whereNotNull('code')
                    ->each(function ($child) {
                        AdminRoleMenu::where('menu_id', $child->id)->delete();
                        $child->delete();
                    });

                // 清理角色关联
                AdminRoleMenu::where('menu_id', $menu->id)->delete();

                $deleted[] = [
                    'code' => $menu->code,
                    'path' => $menu->path,
                ];

                $menu->delete();
            });

        return $deleted;
    }

    /**
     * 递归同步子菜单。
     *
     * 按 code 优先、path 兜底匹配现有子菜单，新增/更新/删除。
     *
     * @return array{added: array, updated: array, validCodes: array<int,string>}
     */
    protected function syncChildren(
        array $children,
        int $parentId,
        string $appId,
        string $terminalType,
        Status $defaultStatus
    ): array {
        $added = [];
        $updated = [];
        $validCodes = [];

        foreach ($children as $childData) {
            [$child, $action] = $this->upsertMenuByCode(
                $childData, $parentId, $appId, $terminalType, $defaultStatus
            );
            $validCodes[] = $child->code;

            if ($action === 'created') {
                $added[] = ['code' => $child->code, 'path' => $child->path];
            } elseif ($action === 'updated') {
                $updated[] = ['code' => $child->code, 'path' => $child->path];
            }

            // 递归处理三级及更深菜单
            if (isset($childData['children'])) {
                $grandchildChanges = $this->syncChildren(
                    $childData['children'], $child->id, $appId, $terminalType, $defaultStatus
                );
                $added = array_merge($added, $grandchildChanges['added']);
                $updated = array_merge($updated, $grandchildChanges['updated']);
                $validCodes = array_merge($validCodes, $grandchildChanges['validCodes']);
            }
        }

        // 注意：不在 syncChildren 内调用 pruneMenusByCode，
        // 避免越界清理。pruneMenusByCode 由顶层 syncMenusByTerminal 统一调用。

        return [
            'added' => $added,
            'updated' => $updated,
            'validCodes' => $validCodes,
        ];
    }

    /**
     * 处理 parent 挂载模式。
     *
     * 支持两种 manifest 写法：
     *
     * 1. 带目录菜单声明（有 title）：
     *    先在系统父菜单下创建/更新一个目录菜单，再把 children 挂到目录菜单下。
     *    {
     *      "title": "版本管理", "icon": "...", "path": "",
     *      "parent": 1, "children": [{...}, {...}]
     *    }
     *
     * 2. 纯挂载声明（无 title）：
     *    children 直接挂到 parent 指定的系统父菜单下。
     *    {
     *      "parent": 15, "children": [{...}, {...}]
     *    }
     *
     * @return array{added: array, updated: array, deleted: array}
     */
    protected function syncParentedMenus(
        string $appId,
        array $menuItems,
        string $terminalType,
        Status $defaultStatus
    ): array {
        $added = [];
        $updated = [];
        $validCodes = [];

        foreach ($menuItems as $menuData) {
            $systemParentId = $this->resolveParentMenu($menuData, $appId);

            if (!$systemParentId) {
                \Log::warning(
                    sprintf('应用 %s 菜单 parent 解析失败，跳过', $appId),
                    ['parent' => $menuData['parent'] ?? null]
                );
                continue;
            }

            // 判断是否有目录菜单声明（有 title 表示需要创建目录菜单作为中间层）
            $hasDirectoryMenu = !empty($menuData['title']);

            if ($hasDirectoryMenu) {
                // 创建/更新目录菜单，其 parent_id 为系统父菜单
                [$directoryMenu, $dirAction] = $this->upsertMenuByCode(
                    $menuData,
                    $systemParentId,
                    $appId,
                    $terminalType,
                    $defaultStatus
                );

                if ($dirAction === 'created') {
                    $added[] = $directoryMenu->name;
                } elseif ($dirAction === 'updated') {
                    $updated[] = $directoryMenu->name;
                }
                $validCodes[] = $directoryMenu->code;

                // children 挂到目录菜单下
                $childrenParentId = $directoryMenu->id;
            } else {
                // 无目录菜单声明，children 直接挂到系统父菜单下
                $childrenParentId = $systemParentId;
            }

            $children = $menuData['children'] ?? [];
            $childChanges = $this->syncChildren(
                $children, $childrenParentId, $appId, $terminalType, $defaultStatus
            );

            $added = array_merge($added, $childChanges['added']);
            $updated = array_merge($updated, $childChanges['updated']);
            $validCodes = array_merge($validCodes, $childChanges['validCodes']);
        }

        // 清理 manifest 中不存在的菜单（仅本应用的菜单，不影响父菜单）
        $deleted = $this->pruneMenusByCode($appId, $terminalType, $validCodes);

        return [
            'added' => $added,
            'updated' => $updated,
            'deleted' => $deleted,
        ];
    }

    /**
     * 同步指定终端的菜单。
     *
     * 处理两种模式：
     * 1. parent 挂载模式：manifest[0] 含 parent 字段 → 调用 syncParentedMenus
     * 2. 独立顶级模式：调用 upsertMenuByCode 处理每个顶级菜单 + syncChildren 处理子菜单
     *
     * 最后调用 pruneMenusByCode 清理 manifest 中不存在的菜单。
     *
     * @return array{added: array, updated: array, deleted: array}
     */
    protected function syncMenusByTerminal(
        string $appId,
        array $menuItems,
        string $terminalType,
        Status $defaultStatus,
        ?int $parentIdOverride = null
    ): array {
        // parent 挂载模式
        if (!empty($menuItems) && isset($menuItems[0]['parent'])) {
            return $this->syncParentedMenus($appId, $menuItems, $terminalType, $defaultStatus);
        }

        $added = [];
        $updated = [];
        $validCodes = [];

        foreach ($menuItems as $menuData) {
            [$menu, $action] = $this->upsertMenuByCode(
                $menuData, $parentIdOverride, $appId, $terminalType, $defaultStatus
            );
            $validCodes[] = $menu->code;

            if ($action === 'created') {
                $added[] = ['code' => $menu->code, 'path' => $menu->path];
            } elseif ($action === 'updated') {
                $updated[] = ['code' => $menu->code, 'path' => $menu->path];
            }

            // 递归处理 children
            if (isset($menuData['children'])) {
                $childChanges = $this->syncChildren(
                    $menuData['children'], $menu->id, $appId, $terminalType, $defaultStatus
                );
                $added = array_merge($added, $childChanges['added']);
                $updated = array_merge($updated, $childChanges['updated']);
                $validCodes = array_merge($validCodes, $childChanges['validCodes']);
            }
        }

        // 清理 manifest 中不存在的菜单
        $deleted = $this->pruneMenusByCode($appId, $terminalType, $validCodes);

        return [
            'added' => $added,
            'updated' => $updated,
            'deleted' => $deleted,
        ];
    }

    /**
     * 首次安装时注册菜单。
     *
     * 复用 upsertMenuByCode 逻辑（首次安装时数据库无旧菜单，全部走新建路径）。
     * 同步注册 admin / user / home 三种终端的菜单。
     */
    protected function registerMenus(array $manifest): void
    {
        $appId = $manifest['id'];
        $defaultStatus = Status::ENABLED;
        $parentMenuIds = is_array($manifest['_parent_menu_ids'] ?? null) ? $manifest['_parent_menu_ids'] : [];

        $this->syncMenusByTerminal(
            $appId, $manifest['menus'] ?? [], 'admin', $defaultStatus,
            $parentMenuIds['admin'] ?? $manifest['_parent_menu_id'] ?? null
        );
        $this->syncMenusByTerminal(
            $appId, $manifest['user_menus'] ?? [], 'user', $defaultStatus,
            $parentMenuIds['user'] ?? null
        );
        $this->syncMenusByTerminal(
            $appId, $manifest['home_menus'] ?? [], 'home', $defaultStatus,
            $parentMenuIds['home'] ?? null
        );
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

    /**
     * 升级时同步菜单：基于 code 优先匹配、path 兜底，保留菜单 ID 和角色关联。
     *
     * 处理 admin / user / home 三种终端的菜单同步，返回变更详情供日志记录。
     *
     * @return array{admin: array, user: array, home: array} 各终端的 added/updated/deleted 列表
     */
    protected function updateMenus(AppModel $app, array $newManifest): array
    {
        $appId = $app->app_id;
        $appDisabled = $app->status !== AppStatus::ENABLED;
        $defaultStatus = $appDisabled ? Status::DISABLED : Status::ENABLED;
        $parentMenuIds = $newManifest['_parent_menu_ids'] ?? $app->manifest['_parent_menu_ids'] ?? [];
        if (! is_array($parentMenuIds)) {
            $parentMenuIds = [];
        }

        return [
            'admin' => $this->syncMenusByTerminal(
                $appId, $newManifest['menus'] ?? [], 'admin', $defaultStatus,
                $parentMenuIds['admin'] ?? $newManifest['_parent_menu_id'] ?? $app->manifest['_parent_menu_id'] ?? null
            ),
            'user' => $this->syncMenusByTerminal(
                $appId, $newManifest['user_menus'] ?? [], 'user', $defaultStatus,
                $parentMenuIds['user'] ?? null
            ),
            'home' => $this->syncMenusByTerminal(
                $appId, $newManifest['home_menus'] ?? [], 'home', $defaultStatus,
                $parentMenuIds['home'] ?? null
            ),
        ];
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

    /**
     * 发布应用静态资源到 public/apps/{appId}
     *
     * 旧实现的两个缺陷（2026-11-26 生产事故根因）：
     * 1. 用 function_exists('symlink') 判断能否建链，只能识别「函数被 disable_functions 禁用」，
     *    识别不了「函数存在但创建失败（无权限 / open_basedir 拦截）」。Linux 上 symlink 默认存在，
     *    于是永远走链接分支，失败即抛 ErrorException → 上传安装报 50001。
     * 2. 降级分支 File::copyDirectory() 的返回值被完全忽略。该方法在源目录不存在、
     *    建目录失败、单个文件复制失败时都只返回 false、不抛异常，
     *    表现为「安装成功、无任何报错，但 public/apps 下始终没有资源目录」。
     *
     * 现策略：
     * 1. 目标已可用（有效链接 / 非空副本）→ 直接返回
     * 2. 目标残留（断链、空目录、旧副本、同名文件）→ 先清理，避免 File exists
     * 3. 依次尝试 符号链接 → 目录复制，每步都校验真实产物
     * 4. 两者均失败 → 记录错误日志（安装主体已提交，不抛错制造「安装失败」假象）
     */
    protected function createAssetSymlink(string $appId, string $appPath): void
    {
        $assetsPath = $this->resolveAssetsDirectory($appPath);
        if ($assetsPath === null) {
            // 应用本身不提供静态资源，无需发布
            return;
        }

        $publicPath = config('apps.public_path').'/'.$appId;
        $publicRoot = dirname($publicPath);

        if (! File::isDirectory($publicRoot)) {
            File::makeDirectory($publicRoot, 0755, true);
        }

        // 已发布且可用：有效链接，或上次降级复制留下的非空副本
        if ($this->isPublishedAssetsUsable($publicPath, $assetsPath)) {
            return;
        }

        // 清理残留目标，避免 symlink/mkdir 抛 File exists
        $this->cleanupAssetTarget($appId, $publicPath);

        // 1) 优先符号链接：以「真实创建成功」为准，不以函数是否存在为准
        if ($this->tryAssetSymlink($assetsPath, $publicPath, $appId)) {
            return;
        }

        // symlink 失败可能留下残缺目标，清理后再复制
        $this->cleanupAssetTarget($appId, $publicPath);

        // 2) 降级目录复制：校验真实产物，不再忽略返回值
        if ($this->copyAssetsDirectory($assetsPath, $publicPath, $appId)) {
            return;
        }

        // 3) 均失败：安装主体已提交，只记录错误，避免误报「安装失败」造成混合状态
        Log::error('应用静态资源发布失败：符号链接与目录复制均未成功', [
            'app' => $appId,
            'source' => $assetsPath,
            'target' => $publicPath,
            'symlink_disabled' => ! function_exists('symlink'),
            'hint' => '检查 public/apps 目录属主与写权限，或核对 PHP 的 open_basedir / disable_functions 配置',
        ]);
    }

    /**
     * 安装/升级完成后同步静态图标；失败只记录日志，不影响安装或升级结果。
     */
    protected function syncAppIcon(string $appId): void
    {
        try {
            $app = AppModel::where('app_id', $appId)->first();
            if ($app !== null) {
                app(AppIconService::class)->sync($app);
            }
        } catch (\Throwable $e) {
            Log::warning('应用图标静态化失败（不影响安装/升级结果）', [
                'app' => $appId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 卸载/删除应用文件后清理静态图标；失败只记录日志，不影响卸载结果。
     */
    protected function removeAppIcon(string $appId): void
    {
        try {
            app(AppIconService::class)->remove($appId);
        } catch (\Throwable $e) {
            Log::warning('应用图标清理失败（不影响卸载结果）', [
                'app' => $appId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 解析应用静态资源目录
     *
     * Linux 文件系统区分大小写，包内目录名若为小写 assets，直接用 '/Assets' 探测会落空，
     * 导致资源发布被静默跳过（Windows 开发机不受影响，故本地无法复现）。
     */
    protected function resolveAssetsDirectory(string $appPath): ?string
    {
        foreach (['Assets', 'assets'] as $name) {
            $path = $appPath.'/'.$name;
            if (File::isDirectory($path)) {
                return $path;
            }
        }

        // 兜底：大小写不敏感匹配一次
        foreach (File::directories($appPath) as $dir) {
            if (strcasecmp(basename($dir), 'Assets') === 0) {
                return $dir;
            }
        }

        return null;
    }

    /**
     * 判断 public/apps/{appId} 是否已是可用的资源发布结果
     */
    protected function isPublishedAssetsUsable(string $publicPath, string $assetsPath): bool
    {
        if (\is_link($publicPath)) {
            // 断链（源目录被删除或改名）不可用，需重建
            return File::isDirectory($publicPath);
        }

        if (! File::isDirectory($publicPath)) {
            return false;
        }

        // 降级复制的产物：源有文件而目标为空，说明上次复制失败，需重做
        return count(File::allFiles($publicPath)) > 0
            || count(File::allFiles($assetsPath)) === 0;
    }

    /**
     * 清理 public/apps/{appId} 的残留目标（断链、目录、同名文件）
     */
    protected function cleanupAssetTarget(string $appId, string $publicPath): void
    {
        if (File::exists($publicPath) || \is_link($publicPath)) {
            $this->removeAssetSymlink($appId);
        }
    }

    /**
     * 尝试创建资源符号链接，失败返回 false 交由上层降级
     */
    protected function tryAssetSymlink(string $assetsPath, string $publicPath, string $appId): bool
    {
        // 被 disable_functions 禁用时 function_exists 返回 false
        if (! function_exists('symlink')) {
            return false;
        }

        try {
            // 抑制警告：成败由返回值 + is_link 双重判定，
            // 避免全局错误处理器把 warning 转成 ErrorException 中断安装
            if (@\symlink($assetsPath, $publicPath) && \is_link($publicPath)) {
                return true;
            }
        } catch (\Throwable $e) {
            Log::warning('应用资源符号链接创建失败，降级为目录复制', [
                'app' => $appId,
                'target' => $publicPath,
                'error' => $e->getMessage(),
            ]);

            return false;
        }

        Log::warning('应用资源符号链接创建失败，降级为目录复制', [
            'app' => $appId,
            'source' => $assetsPath,
            'target' => $publicPath,
        ]);

        return false;
    }

    /**
     * 降级方案：复制资源目录，并校验真实产物
     */
    protected function copyAssetsDirectory(string $assetsPath, string $publicPath, string $appId): bool
    {
        try {
            File::ensureDirectoryExists($publicPath, 0755);

            if (! File::isDirectory($publicPath)) {
                Log::error('应用资源目录创建失败', [
                    'app' => $appId,
                    'target' => $publicPath,
                ]);

                return false;
            }

            // copyDirectory 在建目录失败或单个文件复制失败时返回 false（不抛异常）
            if (File::copyDirectory($assetsPath, $publicPath) === false) {
                Log::error('应用资源目录复制失败', [
                    'app' => $appId,
                    'source' => $assetsPath,
                    'target' => $publicPath,
                ]);

                return false;
            }

            // 二次校验：源有文件但目标为空，说明复制未真正生效
            if (count(File::allFiles($assetsPath)) > 0 && count(File::allFiles($publicPath)) === 0) {
                Log::error('应用资源复制后目标目录为空', [
                    'app' => $appId,
                    'source' => $assetsPath,
                    'target' => $publicPath,
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('应用资源目录复制异常', [
                'app' => $appId,
                'source' => $assetsPath,
                'target' => $publicPath,
                'error' => $e->getMessage(),
            ]);

            return false;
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
        } elseif (File::exists($publicPath)) {
            // 同名普通文件残留（异常产物），一并清掉
            @\unlink($publicPath);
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
