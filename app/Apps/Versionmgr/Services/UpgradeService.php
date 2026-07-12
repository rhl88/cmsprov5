<?php

namespace App\Apps\Versionmgr\Services;

use App\Apps\Versionmgr\Models\SystemVersion;
use App\Apps\Versionmgr\Models\UpgradePackage;
use App\Http\Responses\ApiResponse;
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

    public function startUpgrade(string $targetVersion = ''): array
    {
        $lock = Cache::lock('system_upgrade', 3600);
        if (!$lock->get()) {
            return ApiResponse::error(60013, '当前有升级任务正在执行');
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

            $this->preparePackages($upgradePath);

            $taskId = 'upgrade_' . date('Ymd_His');
            $this->saveUpgradeTask([
                'task_id' => $taskId,
                'from_version' => $current->version,
                'target_version' => $targetVersion,
                'upgrade_path' => $upgradePath,
                'current_step_index' => 0,
                'completed_steps' => [],
                'remaining_steps' => array_column($upgradePath, 'to'),
                'status' => 'pending',
                'error_message' => null,
            ]);

            \App\Apps\Versionmgr\Jobs\UpgradeJob::dispatch($taskId);

            return ApiResponse::success([
                'task_id' => $taskId,
                'from_version' => $current->version,
                'target_version' => $targetVersion,
                'upgrade_path' => array_column($upgradePath, 'to'),
                'current_step' => $upgradePath[0]['to'] ?? '',
                'status' => 'running',
            ], '升级任务已启动');
        } catch (\Throwable $e) {
            $lock->release();
            return ApiResponse::error(60001, '启动升级失败：' . $e->getMessage());
        }
    }

    public function executeUpgradeStep(string $taskId, int $stepIndex): bool
    {
        $task = $this->getUpgradeTask($taskId);
        if (!$task) {
            return false;
        }

        $upgradePath = $task['upgrade_path'];
        if (!isset($upgradePath[$stepIndex])) {
            return false;
        }

        $step = $upgradePath[$stepIndex];
        $this->updateUpgradeTask($taskId, [
            'status' => 'running',
            'current_step_index' => $stepIndex,
        ]);

        try {
            $package = UpgradePackage::findByVersions($step['from'], $step['to']);
            if (!$package) {
                throw new \RuntimeException("升级包不存在：{$step['from']} -> {$step['to']}");
            }

            $extracted = $this->packageService->extractPackage($package->package_path);
            if (!$extracted) {
                throw new \RuntimeException('升级包解压失败');
            }

            $upgradeJson = $extracted['upgrade_json'];
            $extractDir = $extracted['extract_dir'];

            if ($upgradeJson['from_version'] !== $step['from'] || $upgradeJson['to_version'] !== $step['to']) {
                $this->packageService->cleanupExtract($extractDir);
                throw new \RuntimeException('升级包版本号不匹配');
            }

            $this->executeBeforeScript($extractDir, $upgradeJson);

            $backupPath = $this->backupService->createBackup($step['from'], $upgradeJson);
            if (!$backupPath) {
                $this->packageService->cleanupExtract($extractDir);
                throw new \RuntimeException('备份创建失败');
            }

            $this->applyCodeFiles($extractDir, $upgradeJson);

            $this->runMigrations($extractDir);

            $this->deleteFiles($upgradeJson);

            $this->executeAfterScript($extractDir, $upgradeJson);

            $this->updateSystemVersion($step['to'], $upgradeJson, $backupPath);

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');

            $this->packageService->cleanupExtract($extractDir);

            $completedSteps = $task['completed_steps'];
            $completedSteps[] = $step['to'];

            $remainingSteps = $task['remaining_steps'];
            $remainingSteps = array_values(array_diff($remainingSteps, [$step['to']]));

            $this->updateUpgradeTask($taskId, [
                'completed_steps' => $completedSteps,
                'remaining_steps' => $remainingSteps,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('升级步骤执行失败', [
                'task_id' => $taskId,
                'step' => $stepIndex,
                'error' => $e->getMessage(),
            ]);

            $this->updateUpgradeTask($taskId, [
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            $this->executeRollback($taskId, $stepIndex);

            return false;
        }
    }

    protected function applyCodeFiles(string $extractDir, array $upgradeJson): void
    {
        $files = $upgradeJson['files'] ?? [];
        $addFiles = $files['add'] ?? [];
        $modifyFiles = $files['modify'] ?? [];
        $allCopyFiles = array_merge($addFiles, $modifyFiles);

        foreach ($allCopyFiles as $relativePath) {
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

            if (!File::copy($sourcePath, $targetPath)) {
                throw new \RuntimeException("文件替换失败：{$relativePath}");
            }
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

        $relativePath = str_replace(base_path() . '/', '', $migrationPath);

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

        Artisan::call('migrate', [
            '--path' => $relativePath,
            '--force' => true,
        ]);

        $output = Artisan::output();
        if (str_contains($output, 'ErrorException') || str_contains($output, 'SQLSTATE')) {
            throw new \RuntimeException('数据库迁移执行失败：' . $output);
        }
    }

    protected function deleteFiles(array $upgradeJson): void
    {
        $files = $upgradeJson['files'] ?? [];
        $deleteFiles = $files['delete'] ?? [];

        foreach ($deleteFiles as $relativePath) {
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
            $closure = require $scriptPath;
            if (is_callable($closure)) {
                $closure();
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
            $closure = require $scriptPath;
            if (is_callable($closure)) {
                $closure();
            }
        } catch (\Throwable $e) {
            Log::warning('升级后脚本执行失败', ['error' => $e->getMessage()]);
        }
    }

    protected function updateSystemVersion(string $newVersion, array $upgradeJson, string $backupPath): void
    {
        SystemVersion::where('status', 1)->update(['status' => 0]);

        SystemVersion::create([
            'version' => $newVersion,
            'build' => $upgradeJson['build'] ?? date('Ymd'),
            'changelog' => $upgradeJson['changelog'] ?? null,
            'upgrade_type' => '手动升级',
            'status' => 1,
            'operator_id' => Auth::guard('admin')->id(),
            'backup_path' => $backupPath,
            'upgrade_result' => 1,
            'detail' => [
                'files_add' => count($upgradeJson['files']['add'] ?? []),
                'files_modify' => count($upgradeJson['files']['modify'] ?? []),
                'files_delete' => count($upgradeJson['files']['delete'] ?? []),
                'migrations' => count($upgradeJson['migrations'] ?? []),
            ],
        ]);
    }

    public function executeRollback(string $taskId, int $failedStepIndex): void
    {
        $this->updateUpgradeTask($taskId, ['status' => 'rolling_back']);

        try {
            $task = $this->getUpgradeTask($taskId);
            $upgradePath = $task['upgrade_path'];
            $step = $upgradePath[$failedStepIndex];

            $currentVersion = SystemVersion::getCurrentVersionString();

            $failedRecord = SystemVersion::where('status', 1)->orderBy('id', 'desc')->first();
            if ($failedRecord) {
                $backupPath = $failedRecord->backup_path;
                if ($backupPath && File::exists($backupPath)) {
                    $extracted = $this->packageService->extractPackage(
                        UpgradePackage::findByVersions($step['from'], $step['to'])?->package_path ?? ''
                    );
                    $upgradeJson = $extracted ? $extracted['upgrade_json'] : [];

                    $this->backupService->restoreFromBackup($backupPath, $upgradeJson);
                }

                $failedRecord->update([
                    'status' => 0,
                    'upgrade_result' => 0,
                    'error_message' => $task['error_message'],
                ]);
            }

            $previousRecord = SystemVersion::where('version', $step['from'])
                ->orderBy('id', 'desc')
                ->first();

            if ($previousRecord) {
                $previousRecord->update(['status' => 1]);
            }

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');

            $this->updateUpgradeTask($taskId, ['status' => 'rolled_back']);
        } catch (\Throwable $e) {
            Log::error('回滚失败', ['task_id' => $taskId, 'error' => $e->getMessage()]);
            $this->updateUpgradeTask($taskId, ['status' => 'rollback_failed']);
        }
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

            if (!$current->backup_path || !File::exists($current->backup_path)) {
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

            $this->backupService->restoreFromBackup($current->backup_path, []);

            $current->update(['status' => 0, 'upgrade_result' => 0]);
            $previousVersion->update(['status' => 1]);

            Cache::forget('system_current_version');
            Cache::forget('system_current_build');
            Artisan::call('cache:clear');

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

    protected function preparePackages(array &$upgradePath): void
    {
        foreach ($upgradePath as &$step) {
            $localPackage = UpgradePackage::findByVersions($step['from'], $step['to']);
            if ($localPackage) {
                $step['source'] = 'local';
                continue;
            }

            if (!empty($step['download_url'])) {
                $result = $this->packageService->downloadRemotePackage(
                    $step['download_url'],
                    $step['from'],
                    $step['to']
                );
                if ($result['code'] === 0) {
                    $step['source'] = 'remote';
                }
            }
        }
    }

    public function getUpgradeStatus(): array
    {
        $task = $this->findLatestTask();

        if (!$task) {
            return ApiResponse::success([
                'task_id' => null,
                'status' => 'idle',
                'current_step' => null,
                'completed_steps' => [],
                'remaining_steps' => [],
                'progress' => 0,
                'error_message' => null,
            ]);
        }

        $totalSteps = count($task['upgrade_path'] ?? []);
        $completedCount = count($task['completed_steps'] ?? []);
        $progress = $totalSteps > 0 ? round(($completedCount / $totalSteps) * 100) : 0;

        return ApiResponse::success([
            'task_id' => $task['task_id'],
            'status' => $task['status'],
            'current_step' => $task['current_step_index'] ?? null,
            'completed_steps' => $task['completed_steps'] ?? [],
            'remaining_steps' => $task['remaining_steps'] ?? [],
            'progress' => (int) $progress,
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
}
