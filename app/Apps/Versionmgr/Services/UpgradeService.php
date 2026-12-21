<?php

namespace App\Apps\Versionmgr\Services;

use App\Apps\Versionmgr\Models\SystemVersion;
use App\Apps\Versionmgr\Models\UpgradePackage;
use App\Apps\Versionmgr\Support\AppPathHelper;
use App\Http\Responses\ApiResponse;
use App\Models\AppModel;
use App\Services\AppMarketService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class UpgradeService
{
    protected BackupService $backupService;

    protected PackageService $packageService;

    protected VersionCheckService $versionCheckService;

    public function __construct(
        BackupService $backupService,
        PackageService $packageService,
        VersionCheckService $versionCheckService
    ) {
        $this->backupService = $backupService;
        $this->packageService = $packageService;
        $this->versionCheckService = $versionCheckService;
    }

    /**
     * 校验版本管理应用自身是否为最新版本。
     *
     * 系统升级（代码部署、数据库迁移）由本应用执行，若应用自身存在新版本，
     * 旧版应用的升级逻辑缺陷可能影响系统升级流程，因此升级前强制拦截，
     * 引导管理员先在「应用管理」中升级本应用。
     *
     * @return array|null 有新版本时返回拦截错误（ApiResponse::error 结构）；
     *                     无更新、市场未启用或市场不可达时返回 null 放行，
     *                     不因外部依赖故障阻塞系统升级
     */
    protected function ensureAppSelfUpToDate(): ?array
    {
        $app = AppModel::where('app_id', 'versionmgr')->first();
        if (!$app) {
            // 应用安装记录缺失属异常环境，不在本环节处理
            return null;
        }

        // 安装记录可能落后于磁盘代码（本地开发/手工更新未同步记录）：取二者较高值判断，
        // 避免把「代码已是市场最新版」误判成需要升级，进而让自动升级用市场旧包覆盖本地代码
        $currentVersion = (string) $app->version;
        $codeVersion = SelfUpgradeService::codeVersion();
        if ($codeVersion !== '' && version_compare($codeVersion, $currentVersion, '>')) {
            $currentVersion = $codeVersion;
        }

        $updateInfo = app(AppMarketService::class)->checkAppUpdate('versionmgr', $currentVersion);
        if (!$updateInfo) {
            return null;
        }

        return ApiResponse::error(
            60020,
            "检测到版本管理应用有新版本 v{$updateInfo['version']}，需先升级本应用后再执行系统升级"
        );
    }

    public function startUpgrade(string $targetVersion = '', bool $force = false): array
    {
        // 升级过程涉及备份、解压、文件复制等大内存操作，提高限制
        @ini_set('memory_limit', '512M');
        @set_time_limit(0);

        // 同步执行所有升级步骤耗时长，尽早释放 session 锁，
        // 让前端 /api/upgrade/status 轮询请求可以并行进入读取实时进度
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        // 检查是否有活跃任务；force=true 时跳过该检查，
        // 用于上次升级异常中断（进程被杀、超时等）导致任务状态卡死后强制重新升级
        $task = $this->findLatestTask();
        $activeStatuses = ['pending', 'running', 'rolling_back'];
        if (!$force && $task && in_array($task['status'], $activeStatuses)) {
            return ApiResponse::error(60013, '当前有升级任务正在执行');
        }

        // 应用自身版本前置校验：存在新版本时拦截系统升级，引导先升级本应用
        $selfCheckError = $this->ensureAppSelfUpToDate();
        if ($selfCheckError !== null) {
            return $selfCheckError;
        }

        // 无活跃任务，清除残留锁和残留任务文件
        $this->forceClearUpgradeLock();
        $taskFile = storage_path('app_versionmgr/upgrade_task.json');
        if (File::exists($taskFile)) {
            File::delete($taskFile);
        }

        $lock = Cache::lock('system_upgrade', 3600);
        if (!$lock->get()) {
            $this->forceClearUpgradeLock();
            $lock = Cache::lock('system_upgrade', 3600);
            if (!$lock->get()) {
                return ApiResponse::error(60013, '获取升级锁失败，请稍后重试');
            }
        }

        try {
            $current = SystemVersion::getCurrentVersion();
            if (!$current) {
                $lock->release();
                return ApiResponse::error(60003, '无法获取当前版本信息');
            }

            if (empty($targetVersion)) {
                $checkResult = $this->versionCheckService->checkUpdate();
                $targetVersion = $checkResult['data']['latest_version'] ?? '';
                if (empty($targetVersion) || version_compare($targetVersion, $current->version, '<=')) {
                    $lock->release();
                    return ApiResponse::error(60004, '没有可用的升级版本');
                }
            }

            $upgradePath = $this->versionCheckService->calculateUpgradePath($current->version, $targetVersion);

            if (empty($upgradePath)) {
                $lock->release();
                return ApiResponse::error(60004, '无法计算升级路径');
            }

            // 先落任务状态再准备升级包：下载可能耗时较久，
            // 前端轮询 /api/upgrade/status 才能在这期间拿到下载进度
            $taskId = 'upgrade_' . date('Ymd_His');
            $this->saveUpgradeTask([
                'task_id' => $taskId,
                'from_version' => $current->version,
                'target_version' => $targetVersion,
                'upgrade_path' => $upgradePath,
                'current_step_index' => 0,
                'completed_steps' => [],
                'remaining_steps' => array_column($upgradePath, 'to'),
                'status' => 'running',
                'stage' => 'preparing',
                'message' => '正在准备升级包...',
                'download_percent' => 0,
                'error_message' => null,
            ]);

            $this->preparePackages($upgradePath, $taskId);
            $this->updateUpgradeTask($taskId, ['upgrade_path' => $upgradePath]);

            // 直接同步执行所有升级步骤，不走队列
            $totalSteps = count($upgradePath);
            $failed = false;
            $errorMsg = null;

            for ($i = 0; $i < $totalSteps; $i++) {
                try {
                    $stepSuccess = $this->executeUpgradeStep($taskId, $i);
                    if (!$stepSuccess) {
                        $failed = true;
                        $failedTask = $this->getUpgradeTask($taskId);
                        $errorMsg = $failedTask['error_message'] ?? "步骤 {$i} 执行失败";
                        break;
                    }
                } catch (\Throwable $stepEx) {
                    $failed = true;
                    $errorMsg = $stepEx->getMessage();
                    $this->updateUpgradeTask($taskId, [
                        'status' => 'failed',
                        'error_message' => $errorMsg,
                    ]);
                    break;
                }
            }

            $this->forceClearUpgradeLock();

            if (!$failed) {
                $this->updateUpgradeTask($taskId, ['status' => 'success']);
                return ApiResponse::success([
                    'task_id' => $taskId,
                    'from_version' => $current->version,
                    'target_version' => $targetVersion,
                    'upgrade_path' => array_column($upgradePath, 'to'),
                    'current_step' => $upgradePath[0]['to'] ?? '',
                    'status' => 'success',
                    'error_message' => null,
                ], '升级成功');
            }

            return ApiResponse::success([
                'task_id' => $taskId,
                'from_version' => $current->version,
                'target_version' => $targetVersion,
                'upgrade_path' => array_column($upgradePath, 'to'),
                'current_step' => $upgradePath[0]['to'] ?? '',
                'status' => 'failed',
                'error_message' => $errorMsg,
            ], '升级失败');
        } catch (\Throwable $e) {
            // 任务已提前落盘，失败时同步终态，避免任务卡在 running 阻塞后续升级
            if (isset($taskId)) {
                $this->updateUpgradeTask($taskId, [
                    'status' => 'failed',
                    'stage' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);
            }
            $this->forceClearUpgradeLock();
            return ApiResponse::error(60001, '启动升级失败：' . $e->getMessage());
        }
    }

    /**
     * 手动升级：按升级包 ID 直接同步执行，不走队列
     * 所有异常直接捕获并返回具体错误
     */
    public function upgradeByPackage(int $packageId): array
    {
        // 升级过程涉及备份、解压、文件复制等大内存操作，提高限制
        @ini_set('memory_limit', '512M');
        @set_time_limit(0);

        // 同步升级耗时长，尽早释放 session 锁，让前端轮询可并行读取进度
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $package = UpgradePackage::find($packageId);
        if (!$package) {
            return ApiResponse::error(60001, '升级包不存在');
        }
        if ($package->status !== 1) {
            return ApiResponse::error(60001, '该升级包已禁用');
        }

        // 应用自身版本前置校验：存在新版本时拦截系统升级，引导先升级本应用
        $selfCheckError = $this->ensureAppSelfUpToDate();
        if ($selfCheckError !== null) {
            return $selfCheckError;
        }

        $current = SystemVersion::getCurrentVersion();

        // 服务端版本校验：禁止降级；同版本允许重新执行（用于修复已升级系统、
        // 应用重建后的同版本同构建升级包），由前端二次确认后覆盖执行
        $reupgrade = false;
        if ($current) {
            $cmp = version_compare($package->to_version, $current->version);
            if ($cmp < 0) {
                return ApiResponse::error(60005, '目标版本低于当前系统版本，不支持降级');
            }
            $reupgrade = $cmp === 0;
        }

        // 强制清除残留锁和任务文件
        $this->forceClearUpgradeLock();
        $taskFile = storage_path('app_versionmgr/upgrade_task.json');
        if (File::exists($taskFile)) {
            File::delete($taskFile);
        }

        $fromVersion = $current ? $current->version : $package->from_version;
        $taskId = 'manual_' . date('Ymd_His');
        $upgradePath = [['from' => $package->from_version, 'to' => $package->to_version]];

        // 创建任务记录
        $this->saveUpgradeTask([
            'task_id' => $taskId,
            'from_version' => $fromVersion,
            'target_version' => $package->to_version,
            'upgrade_path' => $upgradePath,
            'current_step_index' => 0,
            'completed_steps' => [],
            'remaining_steps' => [$package->to_version],
            'status' => 'running',
            'error_message' => null,
            'reupgrade' => $reupgrade,
            'reupgrade_record_id' => $reupgrade ? $current->id : null,
        ]);

        // 直接同步执行，不走队列
        try {
            $success = $this->executeUpgradeStep($taskId, 0);

            if ($success) {
                $this->updateUpgradeTask($taskId, ['status' => 'success']);
                $this->forceClearUpgradeLock();

                return ApiResponse::success([
                    'task_id' => $taskId,
                    'from_version' => $fromVersion,
                    'target_version' => $package->to_version,
                    'status' => 'success',
                    'error_message' => null,
                ], '升级成功');
            }

            // executeUpgradeStep 返回 false 说明已捕获异常并标记 failed，读取错误信息
            $finalTask = $this->getUpgradeTask($taskId);
            $errorMsg = $finalTask['error_message'] ?? '升级步骤执行失败';

            $this->forceClearUpgradeLock();

            return ApiResponse::success([
                'task_id' => $taskId,
                'from_version' => $fromVersion,
                'target_version' => $package->to_version,
                'status' => 'failed',
                'error_message' => $errorMsg,
            ], '升级失败');
        } catch (\Throwable $e) {
            Log::error('手动升级异常', [
                'task_id' => $taskId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $this->updateUpgradeTask($taskId, [
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
            $this->forceClearUpgradeLock();

            return ApiResponse::success([
                'task_id' => $taskId,
                'from_version' => $fromVersion,
                'target_version' => $package->to_version,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ], '升级失败');
        }
    }

    public function executeUpgradeStep(string $taskId, int $stepIndex): bool
    {
        $task = $this->getUpgradeTask($taskId);
        if (!$task) {
            Log::error('executeUpgradeStep: 任务不存在', ['task_id' => $taskId]);
            return false;
        }

        $upgradePath = $task['upgrade_path'];
        if (!isset($upgradePath[$stepIndex])) {
            Log::error('executeUpgradeStep: 步骤索引越界', [
                'task_id' => $taskId,
                'step_index' => $stepIndex,
                'total_steps' => count($upgradePath),
            ]);
            return false;
        }

        $step = $upgradePath[$stepIndex];
        Log::info('开始执行升级步骤', [
            'task_id' => $taskId,
            'step' => $stepIndex,
            'from' => $step['from'],
            'to' => $step['to'],
        ]);

        $this->updateUpgradeTask($taskId, [
            'status' => 'running',
            'current_step_index' => $stepIndex,
            'stage' => 'extracting',
            'message' => "正在解压升级包（{$step['from']} → {$step['to']}）...",
            'download_percent' => 0,
        ]);

        try {
            // 1. 查找升级包
            $package = UpgradePackage::findByVersions($step['from'], $step['to']);
            if (!$package) {
                throw new \RuntimeException("升级包不存在：{$step['from']} -> {$step['to']}");
            }
            Log::info('升级包已定位', ['package_id' => $package->id, 'path' => $package->resolvePackagePath()]);

            // 2. 解压升级包
            $extracted = $this->packageService->extractPackage($package->resolvePackagePath());
            if (!$extracted) {
                throw new \RuntimeException('升级包解压失败：' . $package->resolvePackagePath());
            }
            Log::info('升级包已解压', ['extract_dir' => $extracted['extract_dir']]);

            $upgradeJson = $extracted['upgrade_json'];
            $extractDir = $extracted['extract_dir'];

            // 3. 校验版本号
            if ($upgradeJson['from_version'] !== $step['from'] || $upgradeJson['to_version'] !== $step['to']) {
                $this->packageService->cleanupExtract($extractDir);
                throw new \RuntimeException("升级包版本号不匹配：期望 {$step['from']}->{$step['to']}，实际 {$upgradeJson['from_version']}->{$upgradeJson['to_version']}");
            }

            // 4. 执行升级前脚本
            Log::info('执行升级前脚本');
            $this->executeBeforeScript($extractDir, $upgradeJson);

            // 5. 创建备份
            Log::info('创建备份');
            $this->updateUpgradeTask($taskId, ['stage' => 'backup', 'backup_percent' => 0, 'message' => '正在创建升级前备份...']);
            $backupPath = $this->backupService->createBackup(
                $step['from'],
                $upgradeJson,
                function (int $percent, string $message) use ($taskId) {
                    $this->updateUpgradeTask($taskId, [
                        'stage' => 'backup',
                        'backup_percent' => $percent,
                        'message' => $message,
                    ]);
                }
            );
            if (!$backupPath) {
                $this->packageService->cleanupExtract($extractDir);
                throw new \RuntimeException('备份创建失败');
            }
            Log::info('备份完成', ['backup_path' => $backupPath]);
            // 记录本次备份路径到任务：同版本重跑失败回滚时必须使用本次备份，
            // 不能依赖版本记录上的 backup_path（那是上一次升级留下的备份）
            $this->updateUpgradeTask($taskId, ['backup_path' => $backupPath]);

            // 6. 应用代码文件
            Log::info('应用代码文件');
            $this->updateUpgradeTask($taskId, ['stage' => 'applying', 'message' => '正在应用代码文件...']);
            $this->applyCodeFiles($extractDir, $upgradeJson);

            // 7. 执行数据库迁移
            Log::info('执行数据库迁移');
            $this->updateUpgradeTask($taskId, ['stage' => 'migrating', 'message' => '正在执行数据库迁移...']);
            $this->runMigrations($extractDir);

            // 8. 删除文件
            Log::info('删除文件');
            $this->updateUpgradeTask($taskId, ['stage' => 'files', 'message' => '正在清理旧文件...']);
            $this->deleteFiles($upgradeJson);

            // 9. 执行升级后脚本
            Log::info('执行升级后脚本');
            $this->updateUpgradeTask($taskId, ['stage' => 'scripts', 'message' => '正在执行升级后脚本...']);
            $this->executeAfterScript($extractDir, $upgradeJson);

            // 10. 更新系统版本
            Log::info('更新系统版本记录');
            $this->updateUpgradeTask($taskId, ['stage' => 'finishing', 'message' => '正在更新版本信息...']);
            $this->updateSystemVersion($step['to'], $upgradeJson, $backupPath);

            // 11. 同步 .env 的 APP_VERSION（安装时固化在 .env，升级包不携带 .env，
            //     必须同步，否则升级后 config('app.version') 仍返回旧版本）
            Log::info('同步 .env APP_VERSION', ['version' => $step['to']]);
            $this->syncEnvAppVersion($step['to']);

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');
            // 清除 config 缓存（若存在），确保后续请求从 .env 读取新版本号
            Artisan::call('config:clear');

            $this->packageService->cleanupExtract($extractDir);

            $completedSteps = $task['completed_steps'];
            $completedSteps[] = $step['to'];

            $remainingSteps = $task['remaining_steps'];
            $remainingSteps = array_values(array_diff($remainingSteps, [$step['to']]));

            $this->updateUpgradeTask($taskId, [
                'completed_steps' => $completedSteps,
                'remaining_steps' => $remainingSteps,
            ]);

            Log::info('升级步骤执行成功', ['task_id' => $taskId, 'step' => $stepIndex]);

            return true;
        } catch (\Throwable $e) {
            Log::error('升级步骤执行失败', [
                'task_id' => $taskId,
                'step' => $stepIndex,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            $this->updateUpgradeTask($taskId, [
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            try {
                $this->executeRollback($taskId, $stepIndex);
            } catch (\Throwable $rollbackEx) {
                Log::error('回滚过程异常', [
                    'task_id' => $taskId,
                    'error' => $rollbackEx->getMessage(),
                ]);
            }

            return false;
        }
    }

    /**
     * 同步 .env 的 APP_VERSION 为指定版本
     *
     * 安装时版本号固化在 .env（install.php 写入），config('app.version') 优先
     * 读取该值；升级包不携带 .env，须在升级完成时同步，否则应用安装时的版本
     * 依赖检测（AppInstallerService::checkRequirements）读到旧版本导致误判。
     *
     * 失败时抛出异常，由外层触发回滚，避免代码已升级而版本号不一致的中间态。
     */
    protected function syncEnvAppVersion(string $version): void
    {
        if (!self::writeEnvAppVersion($version)) {
            throw new \RuntimeException("同步 .env APP_VERSION={$version} 失败，请检查项目根目录 .env 写权限");
        }
    }

    /**
     * 自足实现 .env 的 APP_VERSION 写入
     *
     * 严禁改为调用框架级同名 helper 函数：本应用需运行在旧版本框架上
     * 执行升级（见应用文档 3.4 节），依赖较新框架才有的函数会导致升级死锁。
     * 与框架 helpers.php 中的同名逻辑保持一致，精确匹配行首 APP_VERSION=。
     *
     * @param string      $version 目标版本号
     * @param string|null $envPath .env 路径，默认项目根 .env（测试时可指定临时文件）
     */
    protected static function writeEnvAppVersion(string $version, ?string $envPath = null): bool
    {
        $envPath ??= base_path('.env');

        if (!is_file($envPath) || !is_readable($envPath)) {
            return false;
        }

        $content = file_get_contents($envPath);
        if ($content === false) {
            return false;
        }

        if (preg_match('/^APP_VERSION=.*$/m', $content)) {
            $updated = preg_replace('/^APP_VERSION=.*$/m', "APP_VERSION={$version}", $content);
        } else {
            $updated = rtrim($content) . "\nAPP_VERSION={$version}\n";
        }

        return file_put_contents($envPath, $updated) !== false;
    }

    protected function applyCodeFiles(string $extractDir, array $upgradeJson): void
    {
        $files = $upgradeJson['files'] ?? [];
        $addFiles = $files['add'] ?? [];
        $modifyFiles = $files['modify'] ?? [];
        $allCopyFiles = array_merge($addFiles, $modifyFiles);

        foreach ($allCopyFiles as $relativePath) {
            // 受保护文件不允许被升级包覆盖（数据库/认证等配置由运行环境自行维护）
            if (PackageService::isProtectedPath($relativePath)) {
                Log::warning('跳过受保护文件', ['file' => $relativePath]);
                continue;
            }

            $sourcePath = $extractDir . '/files/' . $relativePath;
            $targetPath = base_path($relativePath);

            if (!File::exists($sourcePath)) {
                $sourcePath = $this->findFileInExtract($extractDir, $relativePath);
                if (!$sourcePath) {
                    Log::warning('升级包中文件不存在', ['file' => $relativePath]);
                    continue;
                }
            }

            $destDir = dirname($targetPath);
            if (!File::isDirectory($destDir)) {
                File::makeDirectory($destDir, 0755, true);
            }

            // 权限诊断：检查目标目录/文件是否可写
            if (!is_writable($destDir)) {
                $dirPerms = substr(sprintf('%o', fileperms($destDir)), -4);
                $dirOwner = function_exists('posix_getpwuid') ? posix_getpwuid(fileowner($destDir))['name'] ?? 'unknown' : 'unknown';
                $phpUser = function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] ?? 'unknown' : 'unknown';
                throw new \RuntimeException(
                    "目录不可写：{$relativePath}\n" .
                    "目录：{$destDir}\n" .
                    "权限：{$dirPerms}，属主：{$dirOwner}，PHP用户：{$phpUser}\n" .
                    "请在服务器执行：chmod -R 755 " . base_path() . " && chown -R www:www " . base_path()
                );
            }

            if (File::exists($targetPath) && !is_writable($targetPath)) {
                $filePerms = substr(sprintf('%o', fileperms($targetPath)), -4);
                throw new \RuntimeException(
                    "文件不可写：{$relativePath}\n" .
                    "文件：{$targetPath}\n" .
                    "权限：{$filePerms}\n" .
                    "请在服务器执行：chmod -R 755 " . base_path() . " && chown -R www:www " . base_path()
                );
            }

            if (!File::copy($sourcePath, $targetPath)) {
                $error = error_get_last()['message'] ?? '未知错误';
                throw new \RuntimeException("文件替换失败：{$relativePath}（{$error}）");
            }

            Log::info('文件已复制', ['file' => $relativePath]);
        }
    }

    protected function findFileInExtract(string $extractDir, string $relativePath): ?string
    {
        $possiblePaths = [
            $extractDir . '/files/add/' . $relativePath,
            $extractDir . '/files/modify/' . $relativePath,
            $extractDir . '/' . $relativePath,
        ];

        foreach ($possiblePaths as $path) {
            if (File::exists($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function runMigrations(string $extractDir): void
    {
        $migrationPath = $extractDir . '/migrations';
        if (!File::isDirectory($migrationPath)) {
            return;
        }

        $migrationFiles = File::glob($migrationPath . '/*.php');
        sort($migrationFiles);

        $pendingMigrations = [];
        foreach ($migrationFiles as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);
            if (!DB::table('migrations')->where('migration', $migrationName)->exists()) {
                $pendingMigrations[] = $migrationName;
            }
        }

        if (empty($pendingMigrations)) {
            return;
        }

        // 直接传绝对路径并启用 --realpath：Windows 下存储路径为反斜杠形式，
        // 若按相对路径剥离前缀（str_replace(base_path() . '/', ...)）会因分隔符
        // 不匹配而失效，导致 migrate --path 收到无效路径、迁移静默跳过
        // （与框架 DeployUpgrade::executeMigrate 的修复方式保持一致）
        Artisan::call('migrate', [
            '--path' => $migrationPath,
            '--realpath' => true,
            '--force' => true,
        ]);

        $output = Artisan::output();
        if (str_contains($output, 'ErrorException') || str_contains($output, 'SQLSTATE')) {
            throw new \RuntimeException('数据库迁移执行失败：' . $output);
        }

        // 防御：上方已确认存在待执行迁移，若提示无可执行迁移，说明迁移路径
        // 解析异常被静默跳过，必须显式失败触发回滚，而非假成功
        if (str_contains($output, 'Nothing to migrate')) {
            throw new \RuntimeException('数据库迁移被静默跳过（Nothing to migrate），迁移路径异常：' . $migrationPath);
        }
    }

    protected function deleteFiles(array $upgradeJson): void
    {
        $files = $upgradeJson['files'] ?? [];
        $deleteFiles = $files['delete'] ?? [];

        foreach ($deleteFiles as $relativePath) {
            if (PackageService::isProtectedPath($relativePath)) {
                Log::warning('跳过受保护文件', ['file' => $relativePath]);
                continue;
            }

            $targetPath = base_path($relativePath);
            if (File::exists($targetPath)) {
                File::delete($targetPath);
            }
        }
    }

    protected function executeBeforeScript(string $extractDir, array $upgradeJson): void
    {
        if (empty($upgradeJson['has_before_script'])) {
            return;
        }

        $scriptPath = $extractDir . '/scripts/before_upgrade.php';
        if (!File::exists($scriptPath)) {
            return;
        }

        try {
            // 用输出缓冲吞掉脚本内的 echo 输出，避免污染接口 JSON 响应
            ob_start();
            try {
                $closure = require $scriptPath;
                if (is_callable($closure)) {
                    $closure();
                }
            } finally {
                $scriptOutput = ob_get_clean();
            }
            if (!empty($scriptOutput)) {
                Log::info('升级前脚本输出', ['output' => trim($scriptOutput)]);
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException('升级前脚本执行失败：' . $e->getMessage());
        }
    }

    protected function executeAfterScript(string $extractDir, array $upgradeJson): void
    {
        if (empty($upgradeJson['has_after_script'])) {
            return;
        }

        $scriptPath = $extractDir . '/scripts/after_upgrade.php';
        if (!File::exists($scriptPath)) {
            return;
        }

        try {
            // 用输出缓冲吞掉脚本内的 echo 输出，避免污染接口 JSON 响应
            ob_start();
            try {
                $closure = require $scriptPath;
                if (is_callable($closure)) {
                    $closure();
                }
            } finally {
                $scriptOutput = ob_get_clean();
            }
            if (!empty($scriptOutput)) {
                Log::info('升级后脚本输出', ['output' => trim($scriptOutput)]);
            }
        } catch (\Throwable $e) {
            Log::warning('升级后脚本执行失败', ['error' => $e->getMessage()]);
        }
    }

    protected function updateSystemVersion(string $newVersion, array $upgradeJson, string $backupPath): void
    {
        SystemVersion::where('status', 1)->update(['status' => 0]);

        $build = $upgradeJson['build'] ?? date('Ymd');

        // 以 version + build 为唯一键，重复升级同一版本时更新记录，避免唯一约束冲突
        SystemVersion::updateOrCreate(
            [
                'version' => $newVersion,
                'build' => $build,
            ],
            [
                'changelog' => $upgradeJson['changelog'] ?? null,
                'upgrade_type' => '手动升级',
                'status' => 1,
                'operator_id' => Auth::guard('admin')->id(),
                'backup_path' => AppPathHelper::toStorageRelative($backupPath),
                'upgrade_result' => 1,
                'detail' => [
                    'files_add' => count($upgradeJson['files']['add'] ?? []),
                    'files_modify' => count($upgradeJson['files']['modify'] ?? []),
                    'files_delete' => count($upgradeJson['files']['delete'] ?? []),
                    'migrations' => count($upgradeJson['migrations'] ?? []),
                ],
            ]
        );
    }

    public function executeRollback(string $taskId, int $failedStepIndex): void
    {
        $this->updateUpgradeTask($taskId, ['status' => 'rolling_back']);

        try {
            $task = $this->getUpgradeTask($taskId);
            $upgradePath = $task['upgrade_path'];
            $step = $upgradePath[$failedStepIndex];
            $isReupgrade = !empty($task['reupgrade']);

            $currentVersion = SystemVersion::getCurrentVersionString();

            $failedRecord = SystemVersion::where('status', 1)->orderBy('id', 'desc')->first();
            if ($failedRecord) {
                // 优先使用本次升级创建的备份；历史任务无该字段时回退到版本记录上的备份
                $backupPath = !empty($task['backup_path'])
                    ? $task['backup_path']
                    : $failedRecord->resolveBackupPath();
                if ($backupPath && File::exists($backupPath)) {
                    $extracted = $this->packageService->extractPackage(
                        UpgradePackage::findByVersions($step['from'], $step['to'])?->resolvePackagePath() ?? ''
                    );
                    $upgradeJson = $extracted ? $extracted['upgrade_json'] : [];

                    $this->backupService->restoreFromBackup($backupPath, $upgradeJson);
                    // 数据库回滚只针对系统表：备份包内仅含系统表，应用表（app_{app_id}_）
                    // 的业务数据保持升级时原样，不会被回滚覆盖
                    $this->backupService->restoreDatabase($backupPath);
                }

                if ($isReupgrade) {
                    // 同版本重跑失败：保留原当前版本记录，不能把系统版本错误回退到上一版本
                    $this->restoreReupgradeRecord($task);
                } else {
                    $failedRecord->update([
                        'status' => 0,
                        'upgrade_result' => 0,
                        'error_message' => $task['error_message'],
                    ]);
                }
            }

            if (! $isReupgrade) {
                $previousRecord = SystemVersion::where('version', $step['from'])
                    ->orderBy('id', 'desc')
                    ->first();

                if ($previousRecord) {
                    $previousRecord->update(['status' => 1]);
                }
            }

            // 恢复 .env 的 APP_VERSION 为回滚目标版本（失败仅记日志，不阻断回滚流程）
            // 同版本重跑的回滚目标仍是当前版本，不能用升级包的 from_version
            $restoreVersion = $isReupgrade ? ($currentVersion ?: $step['from']) : $step['from'];
            if (!self::writeEnvAppVersion($restoreVersion)) {
                Log::warning('回滚后同步 .env APP_VERSION 失败', ['version' => $restoreVersion]);
            }

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            $this->updateUpgradeTask($taskId, ['status' => 'rolled_back']);
        } catch (\Throwable $e) {
            Log::error('回滚失败', ['task_id' => $taskId, 'error' => $e->getMessage()]);
            $this->updateUpgradeTask($taskId, ['status' => 'rollback_failed']);
        }
    }

    /**
     * 同版本重跑失败时恢复版本记录
     *
     * 重跑会复用（同构建号）或新增（不同构建号）当前版本的记录，回滚时不能像跨版本
     * 升级那样停用当前版本并激活上一版本，否则系统版本号会错误回退。这里重新激活
     * 重跑前的当前记录，并把本次新增的版本记录标记为失败。
     */
    protected function restoreReupgradeRecord(array $task): void
    {
        $recordId = (int) ($task['reupgrade_record_id'] ?? 0);
        if ($recordId <= 0) {
            return;
        }

        SystemVersion::where('id', '>', $recordId)->update([
            'status' => 0,
            'upgrade_result' => 0,
            'error_message' => $task['error_message'] ?? null,
        ]);

        SystemVersion::where('id', $recordId)->update(['status' => 1]);
    }

    public function rollback(): array
    {
        $lock = Cache::lock('system_upgrade', 3600);
        if (!$lock->get()) {
            return ApiResponse::error(60013, '当前有升级任务正在执行');
        }

        try {
            $current = SystemVersion::getCurrentVersion();
            if (!$current) {
                $lock->release();
                return ApiResponse::error(60010, '无法获取当前版本信息');
            }

            $backupPath = $current->resolveBackupPath();
            if (! $backupPath || ! File::exists($backupPath)) {
                $lock->release();
                return ApiResponse::error(60010, '没有可用的备份文件');
            }

            $previousVersion = SystemVersion::where('id', '!=', $current->id)
                ->where('version', '!=', $current->version)
                ->orderBy('id', 'desc')
                ->first();

            if (!$previousVersion) {
                $lock->release();
                return ApiResponse::error(60010, '没有可回滚的版本');
            }

            $this->backupService->restoreFromBackup($backupPath, []);
            // 数据库回滚只针对系统表，应用业务数据不参与回滚
            $this->backupService->restoreDatabase($backupPath);

            $current->update(['status' => 0, 'upgrade_result' => 0]);
            $previousVersion->update(['status' => 1]);

            // 恢复 .env 的 APP_VERSION 为回滚目标版本（失败仅记日志，不阻断回滚流程）
            if (!self::writeEnvAppVersion($previousVersion->version)) {
                Log::warning('回滚后同步 .env APP_VERSION 失败', ['version' => $previousVersion->version]);
            }

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');
            Artisan::call('config:clear');

            $lock->release();

            return ApiResponse::success([
                'current_version' => $current->version,
                'rollback_to' => $previousVersion->version,
                'status' => 'rolled_back',
            ], '回滚成功');
        } catch (\Throwable $e) {
            $lock->release();
            return ApiResponse::error(60010, '回滚失败：' . $e->getMessage());
        }
    }

    protected function preparePackages(array &$upgradePath, string $taskId): void
    {
        foreach ($upgradePath as &$step) {
            $localPackage = UpgradePackage::findByVersions($step['from'], $step['to']);
            if ($localPackage) {
                $step['source'] = 'local';
                continue;
            }

            if (empty($step['download_url'])) {
                throw new \RuntimeException("升级包准备失败（{$step['from']} -> {$step['to']}）：版本服务未提供下载地址");
            }

            $this->updateUpgradeTask($taskId, [
                'stage' => 'downloading',
                'download_percent' => 0,
                'message' => "正在下载升级包（{$step['from']} → {$step['to']}） 0%",
            ]);

            $result = $this->packageService->downloadRemotePackage(
                $step['download_url'],
                $step['from'],
                $step['to'],
                function (int $percent) use ($taskId, $step) {
                    $this->updateUpgradeTask($taskId, [
                        'stage' => 'downloading',
                        'download_percent' => $percent,
                        'message' => "正在下载升级包（{$step['from']} → {$step['to']}） {$percent}%",
                    ]);
                }
            );
            if ($result['code'] !== 0) {
                throw new \RuntimeException(
                    "升级包准备失败（{$step['from']} -> {$step['to']}）：" . ($result['message'] ?? '未知错误')
                );
            }

            $this->updateUpgradeTask($taskId, ['download_percent' => 100]);
            $step['source'] = 'remote';
        }
    }

    public function getUpgradeStatus(): array
    {
        $task = $this->findLatestTask();

        if (!$task) {
            return ApiResponse::success([
                'task_id' => null,
                'status' => 'idle',
                'stage' => null,
                'message' => null,
                'download_percent' => 0,
                'backup_percent' => 0,
                'current_step' => null,
                'completed_steps' => [],
                'remaining_steps' => [],
                'progress' => 0,
                'error_message' => null,
            ]);
        }

        // 任务已终态但锁仍残留，自动释放
        $terminalStatuses = ['success', 'failed', 'rolled_back', 'rollback_failed'];
        if (in_array($task['status'], $terminalStatuses)) {
            $lock = Cache::lock('system_upgrade', 3600);
            try {
                $lock->release();
            } catch (\Throwable $e) {
                // 忽略
            }
        }

        $totalSteps = count($task['upgrade_path'] ?? []);
        $completedCount = count($task['completed_steps'] ?? []);

        // 运行中按当前阶段折算进度：下载/备份/迁移等耗时环节也能看到进度条前进
        $stageWeights = [
            'preparing' => 0.05,
            'extracting' => 0.4,
            'backup' => 0.5,
            'applying' => 0.65,
            'migrating' => 0.8,
            'files' => 0.88,
            'scripts' => 0.93,
            'finishing' => 0.97,
        ];
        $stage = $task['stage'] ?? '';
        $currentFraction = 0.0;
        if (($task['status'] ?? '') === 'running') {
            if ($stage === 'downloading') {
                // 下载折算为单步的 30%，避免多步升级时进度条来回跳动
                $currentFraction = 0.3 * ((int) ($task['download_percent'] ?? 0)) / 100;
            } elseif ($stage === 'backup') {
                // 备份阶段在 40%~50% 区间内按备份进度推进，避免长时间停在固定百分比
                $currentFraction = 0.4 + 0.1 * ((int) ($task['backup_percent'] ?? 0)) / 100;
            } elseif (isset($stageWeights[$stage])) {
                $currentFraction = $stageWeights[$stage];
            }
        }

        $progress = $totalSteps > 0
            ? (int) round((($completedCount + $currentFraction) / $totalSteps) * 100)
            : 0;

        return ApiResponse::success([
            'task_id' => $task['task_id'],
            'status' => $task['status'],
            'stage' => $stage,
            'message' => $task['message'] ?? null,
            'download_percent' => (int) ($task['download_percent'] ?? 0),
            'backup_percent' => (int) ($task['backup_percent'] ?? 0),
            'current_step' => $task['current_step_index'] ?? null,
            'completed_steps' => $task['completed_steps'] ?? [],
            'remaining_steps' => $task['remaining_steps'] ?? [],
            'progress' => $progress,
            'error_message' => $task['error_message'] ?? null,
        ]);
    }

    protected function saveUpgradeTask(array $task): void
    {
        $taskDir = storage_path('app_versionmgr');
        if (!File::isDirectory($taskDir)) {
            File::makeDirectory($taskDir, 0755, true);
        }

        File::put($taskDir . '/upgrade_task.json', json_encode($task, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    protected function getUpgradeTask(string $taskId): ?array
    {
        $taskFile = storage_path('app_versionmgr/upgrade_task.json');
        if (!File::exists($taskFile)) {
            return null;
        }

        $task = json_decode(File::get($taskFile), true);
        return $task && $task['task_id'] === $taskId ? $task : null;
    }

    protected function updateUpgradeTask(string $taskId, array $updates): void
    {
        $task = $this->getUpgradeTask($taskId);
        if (!$task) {
            return;
        }

        $task = array_merge($task, $updates);
        $this->saveUpgradeTask($task);
    }

    protected function findLatestTask(): ?array
    {
        $taskFile = storage_path('app_versionmgr/upgrade_task.json');
        if (!File::exists($taskFile)) {
            return null;
        }

        return json_decode(File::get($taskFile), true);
    }

    /**
     * 强制清除升级锁，兼容 database / redis / file 等缓存驱动
     *
     * 注意：
     *  - Cache::forget() 走普通缓存连接（cache store），而 Redis 驱动下
     *    RedisStore::lock() 走 lockConnection（默认 default 库），两者可能是不同的
     *    Redis 数据库。因此仅 Cache::forget() 删不掉残留锁，必须通过
     *    Cache::lock(...)->forceRelease()（内部走 lockConnection）删除。
     */
    protected function forceClearUpgradeLock(): void
    {
        // 1) database 驱动下，锁存储在 cache_locks 表，直接删除相关锁记录
        try {
            $store = Cache::getStore();
            if ($store instanceof \Illuminate\Cache\DatabaseStore) {
                $connection = $store->getConnection();
                // 清除所有包含 system_upgrade 的锁记录（含前缀）
                $connection->table('cache_locks')
                    ->where('key', 'like', '%system_upgrade%')
                    ->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('强制清除升级锁失败（cache_locks 表）', ['error' => $e->getMessage()]);
        }

        // 2) 兼容 LockProvider 驱动（redis / database / file 等）：无视 owner 强制释放
        //    锁 key = 前缀 + 'system_upgrade'，与 Cache::forget() 的 key 一致。
        //    redis 驱动下 forceRelease 走 lockConnection，可正确删除 lockConnection 中的锁；
        //    database / file 驱动下同样通过各自实现删除。
        try {
            $lock = Cache::lock('system_upgrade', 3600);
            $lock->forceRelease();
        } catch (\Throwable $e) {
            Log::warning('强制清除升级锁失败（forceRelease）', ['error' => $e->getMessage()]);
        }

        // 3) 兜底清理缓存条目（非锁场景的遗留 key）
        Cache::forget('system_upgrade');
    }
}
