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
     */
    public function createBackup(string $appId): array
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

        $timestamp = date('YmdHis');
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$timestamp}";

        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        try {
            // 备份数据库
            $dbResult = $this->backupDatabase($backupDir, $dbTables);
            if (! $dbResult) {
                throw new \RuntimeException('数据库备份失败');
            }

            // 备份程序文件
            $codeResult = $this->backupCodeFiles($backupDir, $appPath);
            if (! $codeResult) {
                throw new \RuntimeException('程序文件备份失败');
            }

            // 写入备份清单
            $manifest = [
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'timestamp' => $timestamp,
                'db_tables' => $dbTables,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            File::put($backupDir . '/backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // 打包为ZIP
            $zipPath = $this->packageBackup($backupDir, $appId, $timestamp);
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
                'db_tables' => $dbTables,
                'status' => 1,
                'operator_id' => Auth::guard('admin')->id(),
            ]);

            // 清理旧备份，每个应用最多保留10份
            $this->cleanupOldBackups($appId);

            return ApiResponse::success($backupRecord, '备份成功');
        } catch (\Throwable $e) {
            // 清理临时目录
            if (File::isDirectory($backupDir)) {
                File::deleteDirectory($backupDir);
            }

            Log::error('应用备份失败', ['app_id' => $appId, 'error' => $e->getMessage()]);

            // 记录失败日志
            AppBackup::create([
                'app_id' => $appId,
                'app_name' => $app->name,
                'app_version' => $app->version,
                'backup_type' => 'full',
                'file_path' => '',
                'file_size' => 0,
                'db_tables' => $dbTables,
                'status' => 0,
                'operator_id' => Auth::guard('admin')->id(),
                'error_message' => $e->getMessage(),
            ]);

            return ApiResponse::error(50020, '备份失败：' . $e->getMessage());
        }
    }

    /**
     * 从备份恢复应用
     */
    public function restoreBackup(int $backupId): array
    {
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
     * 备份应用关联的数据表
     */
    protected function backupDatabase(string $backupDir, array $tables): bool
    {
        try {
            $sqlLines = [];

            foreach ($tables as $tableName) {
                if (! Schema::hasTable($tableName)) {
                    continue;
                }

                // 获取建表语句
                $createTable = DB::selectOne("SHOW CREATE TABLE `{$tableName}`");
                $createKey = "Create Table";
                if (isset($createTable->$createKey)) {
                    $sqlLines[] = "DROP TABLE IF EXISTS `{$tableName}`;";
                    $sqlLines[] = $createTable->$createKey . ";";
                }

                // 获取数据
                $rows = DB::table($tableName)->get();
                if ($rows->isNotEmpty()) {
                    $columns = array_keys((array) $rows->first());
                    $columnList = '`' . implode('`, `', $columns) . '`';

                    foreach ($rows as $row) {
                        $values = array_map(function ($val) {
                            return is_null($val) ? 'NULL' : "'" . addslashes($val) . "'";
                        }, (array) $row);
                        $sqlLines[] = "INSERT INTO `{$tableName}` ({$columnList}) VALUES (" . implode(', ', $values) . ");";
                    }
                }

                $sqlLines[] = '';
            }

            File::put($backupDir . '/db_backup.sql', implode("\n", $sqlLines));

            return true;
        } catch (\Throwable $e) {
            Log::error('数据库备份失败', ['tables' => $tables, 'error' => $e->getMessage()]);

            return false;
        }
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
     * 恢复数据库
     */
    protected function restoreDatabase(string $sqlFile, array $expectedTables): bool
    {
        try {
            // 先删除现有表（按依赖反序）
            if (! empty($expectedTables)) {
                DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                foreach ($expectedTables as $tableName) {
                    if (Schema::hasTable($tableName)) {
                        Schema::drop($tableName);
                    }
                }
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }

            // 执行SQL恢复
            $sql = File::get($sqlFile);
            if (! empty($sql)) {
                DB::unprepared($sql);
            }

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
     * 从导入的SQL文件恢复数据库（与restoreDatabase类似但不依赖备份记录）
     */
    protected function restoreDatabaseFromImport(string $sqlFile, array $expectedTables): bool
    {
        try {
            if (empty($expectedTables)) {
                // 无表信息时直接执行整个SQL
                $sql = File::get($sqlFile);
                if (! empty($sql)) {
                    DB::unprepared($sql);
                }
                return true;
            }

            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($expectedTables as $tableName) {
                if (Schema::hasTable($tableName)) {
                    Schema::drop($tableName);
                }
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');

            $sql = File::get($sqlFile);
            if (! empty($sql)) {
                DB::unprepared($sql);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('导入数据库恢复失败', ['error' => $e->getMessage()]);
            throw $e;
        }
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
