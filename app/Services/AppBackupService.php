<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\AppBackup;
use App\Models\AppModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ZipArchive;
use App\Helpers\DatabaseBackupHelper;

class AppBackupService
{
    protected string $backupBasePath;

    public function __construct()
    {
        $this->backupBasePath = storage_path('app_backups');
    }

    /**
     * 获取应用的备份列表
     */
    public function getBackupList(string $appId): array
    {
        $backups = AppBackup::where('app_id', $appId)
            ->orderBy('id', 'desc')
            ->get();

        return ApiResponse::success($backups);
    }

    /**
     * 创建应用备份（数据表 + 程序包）
     * 内部拆分为 prepareBackup / backupTable / finishBackup 三步，
     * 便于前端 AJAX 分步调用来展示进度。
     */
    public function createBackup(string $appId, int $volumeSizeMB = 2): array
    {
        set_time_limit(0);

        // Step 1: 准备备份环境
        $prepResult = $this->prepareBackup($appId, $volumeSizeMB);
        if ($prepResult['code'] !== 0) {
            return $prepResult;
        }

        $sessionId = $prepResult['data']['session_id'];
        $tables = $prepResult['data']['tables'];

        // Step 2: 逐个备份数据表
        foreach ($tables as $table) {
            $tableResult = $this->backupTable($appId, $sessionId, $table, $volumeSizeMB);
            if ($tableResult['code'] !== 0) {
                $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";
                if (File::isDirectory($backupDir)) {
                    File::deleteDirectory($backupDir);
                }
                Log::error('应用备份失败', ['app_id' => $appId, 'table' => $table, 'error' => $tableResult['message'] ?? '']);
                return ApiResponse::error(50020, '备份失败：' . ($tableResult['message'] ?? ''));
            }
        }

        // Step 3: 完成打包
        return $this->finishBackup($appId, $sessionId);
    }

    /**
     * 第一步：准备备份环境
     *
     * 验证应用是否存在、获取数据表列表、创建临时备份目录。
     * 返回会话 ID（session_id），前端后续步骤需携带此 ID。
     */
    public function prepareBackup(string $appId, int $volumeSizeMB = 2): array
    {
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装');
        }

        $appPath = $this->resolveAppPath($app);
        if (! File::isDirectory($appPath)) {
            return ApiResponse::error(50001, '应用目录不存在');
        }

        // 获取应用关联的数据表
        $dbTables = $this->getAppTables($appId, $appPath);
        if (empty($dbTables)) {
            return ApiResponse::error(50020, '未找到应用关联的数据表，无法备份');
        }

        $sessionId = date('YmdHis');
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";

        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        return ApiResponse::success([
            'session_id' => $sessionId,
            'tables' => $dbTables,
            'total_tables' => count($dbTables),
        ], '备份准备完成');
    }

    /**
     * 第二步：备份单个数据表（流式分卷写入）
     *
     * 使用 DatabaseBackupHelper::streamTableData 流式备份一张表的数据，
     * 并将已备份的表信息记录到 .backed_up_tables.json 跟踪文件中。
     */
    public function backupTable(string $appId, string $sessionId, string $table, int $volumeSizeMB = 2): array
    {
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";

        if (! File::isDirectory($backupDir)) {
            return ApiResponse::error(50025, '备份会话已过期或目录不存在');
        }

        if (! Schema::hasTable($table)) {
            return ApiResponse::error(50026, "数据表 {$table} 不存在");
        }

        try {
            // 使用 helper 流式备份该表数据
            $files = DatabaseBackupHelper::streamTableData($table, $backupDir, $volumeSizeMB);

            // 记录已备份的表到跟踪文件
            $trackFile = $backupDir . '/.backed_up_tables.json';
            $backedUp = [];
            if (File::exists($trackFile)) {
                $backedUp = json_decode(File::get($trackFile), true) ?: [];
            }
            $backedUp[] = [
                'table' => $table,
                'files' => $files,
                'backed_at' => date('Y-m-d H:i:s'),
            ];
            File::put($trackFile, json_encode($backedUp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            return ApiResponse::success([
                'table' => $table,
                'files' => $files,
                'volume_count' => count($files),
            ], "数据表 {$table} 备份完成");
        } catch (\Throwable $e) {
            Log::error('数据表备份失败', ['table' => $table, 'error' => $e->getMessage()]);
            return ApiResponse::error(50026, "数据表 {$table} 备份失败：" . $e->getMessage());
        }
    }

    /**
     * 第三步：完成备份打包
     *
     * 读取 .backed_up_tables.json 获取已备份表列表，扫描 SQL 文件，
     * 生成分卷清单和备份清单，备份程序文件，打包 ZIP，记录备份记录到数据库。
     */
    public function finishBackup(string $appId, string $sessionId): array
    {
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";

        if (! File::isDirectory($backupDir)) {
            return ApiResponse::error(50025, '备份会话已过期或目录不存在');
        }

        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装');
        }

        $appPath = $this->resolveAppPath($app);

        // 读取已备份的表跟踪文件
        $trackFile = $backupDir . '/.backed_up_tables.json';
        $tables = [];
        $allSqlFiles = [];
        if (File::exists($trackFile)) {
            $backedUp = json_decode(File::get($trackFile), true) ?: [];
            foreach ($backedUp as $entry) {
                $tables[] = $entry['table'];
                $allSqlFiles = array_merge($allSqlFiles, $entry['files']);
            }
        }

        // 扫描所有 .sql 文件作为兜底（兼容无跟踪文件的场景）
        if (empty($allSqlFiles)) {
            $sqlFiles = File::glob($backupDir . '/*.sql');
            if (! empty($sqlFiles)) {
                $allSqlFiles = $sqlFiles;
            }
        }

        // 去重
        $allSqlFiles = array_values(array_unique($allSqlFiles));

        try {
            // 写入分卷清单
            $volumeSizeMB = 2;
            DatabaseBackupHelper::writeVolumeManifest($backupDir, $volumeSizeMB, $tables, $allSqlFiles);

            // 写入备份清单
            $manifest = [
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'timestamp' => $sessionId,
                'db_tables' => $tables,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            File::put($backupDir . '/backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // 备份程序文件（应用目录不存在时仍可打包数据库备份）
            if (File::isDirectory($appPath)) {
                $codeResult = $this->backupCodeFiles($backupDir, $appPath);
                if (! $codeResult) {
                    Log::warning('程序文件备份失败，仅保留数据库备份', ['app_id' => $appId]);
                }
            } else {
                Log::warning('应用目录不存在，仅打包数据库备份', ['app_id' => $appId, 'app_path' => $appPath]);
            }

            // 打包为ZIP
            $zipPath = $this->packageBackup($backupDir, $appId, $sessionId);
            if (! $zipPath) {
                throw new \RuntimeException('备份打包失败');
            }

            // 清理临时目录
            File::deleteDirectory($backupDir);

            $fileSize = File::size($zipPath);

            // 记录到数据库
            $backupRecord = AppBackup::create([
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'backup_type' => 'full',
                'file_path' => $zipPath,
                'file_size' => $fileSize,
                'db_tables' => $tables,
                'status' => 1,
                'operator_id' => Auth::guard('admin')->id(),
            ]);

            // 清理旧备份，每个应用最多保留10份
            $this->cleanupOldBackups($appId);

            return ApiResponse::success([
                'backup_id' => $backupRecord->id,
                'file_size' => $fileSize,
            ], '备份完成');
        } catch (\Throwable $e) {
            // 清理临时目录
            if (File::isDirectory($backupDir)) {
                File::deleteDirectory($backupDir);
            }

            Log::error('应用备份完成失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            // 记录失败日志
            AppBackup::create([
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'backup_type' => 'full',
                'file_path' => '',
                'file_size' => 0,
                'db_tables' => $tables,
                'status' => 0,
                'operator_id' => Auth::guard('admin')->id(),
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50020, '备份完成失败：' . $e->getMessage());
        }
    }

    /**
     * 从备份恢复应用
     */
    public function restoreBackup(int $backupId): array
    {
        set_time_limit(0);

        $backup = AppBackup::find($backupId);
        if (! $backup) {
            return ApiResponse::error(50021, '备份记录不存在');
        }

        if ($backup->status !== 1) {
            return ApiResponse::error(50022, '该备份状态异常，无法恢复');
        }

        if (! File::exists($backup->file_path)) {
            return ApiResponse::error(50023, '备份文件不存在，可能已被清理');
        }

        $app = AppModel::where('app_id', $backup->app_id)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装，无法恢复');
        }

        $tempDir = $this->backupBasePath . "/{$backup->app_id}/temp_restore_" . time();
        File::makeDirectory($tempDir, 0755, true);

        try {
            // 解压备份包
            $zip = new ZipArchive;
            if ($zip->open($backup->file_path) !== true) {
                throw new \RuntimeException('无法打开备份文件');
            }
            $zip->extractTo($tempDir);
            $zip->close();

            // 恢复数据库
            $sqlFile = $tempDir . '/db_backup.sql';
            if (File::exists($sqlFile)) {
                $dbResult = $this->restoreDatabase($sqlFile, $backup->db_tables ?? []);
                if (! $dbResult) {
                    throw new \RuntimeException('数据库恢复失败');
                }
            }

            // 恢复程序文件
            $codeDir = $tempDir . '/code';
            $appPath = $this->resolveAppPath($app);
            if (File::isDirectory($codeDir) && File::isDirectory($appPath)) {
                $this->restoreCodeFiles($codeDir, $appPath);
            }

            // 清理临时目录
            File::deleteDirectory($tempDir);

            return ApiResponse::success(null, '恢复成功');
        } catch (\Throwable $e) {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }

            Log::error('应用备份恢复失败', ['backup_id' => $backupId, 'error' => $e->getMessage()]);

            return ApiResponse::error(50024, '恢复失败：' . $e->getMessage());
        }
    }

    /**
     * 删除备份记录及文件
     */
    public function deleteBackup(int $backupId): array
    {
        $backup = AppBackup::find($backupId);
        if (! $backup) {
            return ApiResponse::error(50021, '备份记录不存在');
        }

        if ($backup->file_path && File::exists($backup->file_path)) {
            File::delete($backup->file_path);
        }

        $backup->delete();

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 获取应用关联的数据表
     * 通过解析 Migrations 文件中的 Schema::create 获取表名
     */
    protected function getAppTables(string $appId, string $appPath): array
    {
        $tables = [];

        // 方式1：从 Migrations 目录解析
        $migrationPath = $appPath . '/Migrations';
        if (File::isDirectory($migrationPath)) {
            $files = File::glob($migrationPath . '/*.php');
            foreach ($files as $file) {
                $content = file_get_contents($file);
                if (preg_match_all("/Schema::create\(\s*'(\w+)'/", $content, $matches)) {
                    $tables = array_merge($tables, $matches[1]);
                }
            }
        }

        // 方式2：通过表前缀匹配
        $prefix = app_id_to_table_prefix($appId);
        if (! empty($prefix)) {
            $dbName = config('database.connections.mysql.database');
            $likePrefix = str_replace('_', '\\_', $prefix) . '%';
            $prefixedTables = DB::select(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME LIKE ?",
                [$dbName, $likePrefix]
            );
            foreach ($prefixedTables as $row) {
                $tableName = $row->TABLE_NAME;
                if (! in_array($tableName, $tables)) {
                    $tables[] = $tableName;
                }
            }
        }

        // 过滤：仅保留实际存在的表
        $tables = array_filter($tables, fn($table) => Schema::hasTable($table));

        return array_values(array_unique($tables));
    }

    /**
     * 备份应用程序文件
     */
    protected function backupCodeFiles(string $backupDir, string $appPath): bool
    {
        try {
            $codeDir = $backupDir . '/code';
            if (! File::isDirectory($codeDir)) {
                File::makeDirectory($codeDir, 0755, true);
            }

            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($appPath, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            $appPathReal = realpath($appPath);
            foreach ($files as $file) {
                if (! $file->isFile()) {
                    continue;
                }
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($appPathReal) + 1);
                $relativePath = str_replace('\\', '/', $relativePath);

                $destDir = $codeDir . '/' . dirname($relativePath);
                if (! File::isDirectory($destDir)) {
                    File::makeDirectory($destDir, 0755, true);
                }
                File::copy($filePath, $codeDir . '/' . $relativePath);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('程序文件备份失败', ['app_path' => $appPath, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * 打包备份为ZIP
     */
    protected function packageBackup(string $backupDir, string $appId, string $timestamp): ?string
    {
        $appBackupDir = $this->backupBasePath . "/{$appId}";
        if (! File::isDirectory($appBackupDir)) {
            File::makeDirectory($appBackupDir, 0755, true);
        }

        $zipPath = $appBackupDir . "/backup_{$timestamp}.zip";

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            Log::error('无法创建备份压缩包', ['path' => $zipPath]);

            return null;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($backupDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen(realpath($backupDir)) + 1);
            $relativePath = str_replace('\\', '/', $relativePath);
            $zip->addFile($filePath, $relativePath);
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * 恢复数据库（使用流式分卷恢复）
     */
    protected function restoreDatabase(string $sqlFile, array $expectedTables): bool
    {
        try {
            $dirPath = dirname($sqlFile);

            // 先 DROP 旧表
            if (! empty($expectedTables)) {
                DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($expectedTables as $tableName) {
                    if (Schema::hasTable($tableName)) {
                        Schema::drop($tableName);
                    }
                }
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }

            // 获取分卷文件列表（自动兼容旧版单文件）
            $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($dirPath);

            // 流式恢复
            DatabaseBackupHelper::streamRestore($sqlFiles, []); // 表已手动 DROP

            return true;
        } catch (\Throwable $e) {
            Log::error('数据库恢复失败', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 恢复程序文件
     */
    protected function restoreCodeFiles(string $codeDir, string $appPath): void
    {
        // 先清空现有应用目录
        File::deleteDirectory($appPath);
        File::makeDirectory($appPath, 0755, true);

        // 从备份目录复制文件
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($codeDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $codeDirReal = realpath($codeDir);
            $relativePath = substr($filePath, strlen($codeDirReal) + 1);
            $relativePath = str_replace('\\', '/', $relativePath);

            $destDir = $appPath . '/' . dirname($relativePath);
            if (! File::isDirectory($destDir)) {
                File::makeDirectory($destDir, 0755, true);
            }
            File::copy($filePath, $appPath . '/' . $relativePath);
        }
    }

    /**
     * 清理旧备份，每个应用最多保留10份
     */
    protected function cleanupOldBackups(string $appId): void
    {
        $backups = AppBackup::where('app_id', $appId)
            ->where('status', 1)
            ->orderBy('id', 'desc')
            ->get();

        if ($backups->count() <= 10) {
            return;
        }

        $toDelete = $backups->slice(10);
        foreach ($toDelete as $backup) {
            if ($backup->file_path && File::exists($backup->file_path)) {
                File::delete($backup->file_path);
            }
            $backup->delete();
        }
    }

    /**
     * 获取备份文件路径（用于下载导出）
     */
    public function getBackupFilePath(int $backupId): ?string
    {
        $backup = AppBackup::find($backupId);
        if (! $backup || $backup->status !== 1) {
            return null;
        }

        if (! $backup->file_path || ! File::exists($backup->file_path)) {
            return null;
        }

        return $backup->file_path;
    }

    /**
     * 从上传的备份包恢复应用（跨站点导入）
     *
     * @param string $appId 目标应用ID
     * @param \Illuminate\Http\UploadedFile $file 上传的备份ZIP文件
     */
    public function importBackup(string $appId, \Illuminate\Http\UploadedFile $file): array
    {
        set_time_limit(0);

        // 验证目标应用存在
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '目标应用未安装');
        }

        // 验证上传文件格式
        if (! $file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return ApiResponse::error(40001, '仅支持 .zip 格式的备份包');
        }

        $tempDir = $this->backupBasePath . "/{$appId}/temp_import_" . time();
        File::makeDirectory($tempDir, 0755, true);

        try {
            // 解压上传的备份包
            $zipPath = $file->path();
            $zip = new ZipArchive;
            if ($zip->open($zipPath) !== true) {
                throw new \RuntimeException('无法打开备份文件，可能已损坏或不是有效的ZIP文件');
            }
            $zip->extractTo($tempDir);
            $zip->close();

            // 验证备份包结构：必须包含 backup_manifest.json 或 db_backup.sql
            $hasManifest = File::exists($tempDir . '/backup_manifest.json');
            $hasDbSql = File::exists($tempDir . '/db_backup.sql');

            if (! $hasDbSql) {
                throw new \RuntimeException('备份包无效：缺少 db_backup.sql 文件');
            }

            // 读取备份清单获取表列表
            $importTables = [];
            if ($hasManifest) {
                $manifest = json_decode(File::get($tempDir . '/backup_manifest.json'), true);
                $importTables = $manifest['db_tables'] ?? [];
            }

            // 恢复数据库
            $sqlFile = $tempDir . '/db_backup.sql';
            $dbResult = $this->restoreDatabaseFromImport($sqlFile, $importTables);

            // 恢复程序文件
            $codeDir = $tempDir . '/code';
            $appPath = $this->resolveAppPath($app);
            if (File::isDirectory($codeDir)) {
                $this->restoreCodeFiles($codeDir, $appPath);
            }

            // 清理临时目录
            File::deleteDirectory($tempDir);

            // 记录导入日志
            AppBackup::create([
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'backup_type' => 'import',
                'file_path' => '',
                'file_size' => $file->getSize(),
                'db_tables' => $importTables,
                'status' => 1,
                'operator_id' => Auth::guard('admin')->id(),
            ]);

            return ApiResponse::success(null, '从备份包恢复成功');
        } catch (\Throwable $e) {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
            Log::error('导入备份失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            return ApiResponse::error(50024, '导入失败：' . $e->getMessage());
        }
    }

    /**
     * 从导入的SQL文件恢复数据库（委托 restoreDatabase 处理）
     */
    protected function restoreDatabaseFromImport(string $sqlFile, array $expectedTables): bool
    {
        return $this->restoreDatabase($sqlFile, $expectedTables);
    }

    /**
     * 解析应用路径
     */
    protected function resolveAppPath(AppModel $app): string
    {
        $path = $app->path;
        if (! str_starts_with($path, '/') && ! str_starts_with($path, '\\') && ! preg_match('/^[A-Za-z]:/', $path)) {
            return base_path($path);
        }

        return $path;
    }
}
