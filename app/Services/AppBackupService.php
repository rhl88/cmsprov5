<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Helpers\AppPathHelper;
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

        // Step 2: 逐个备份数据表（每张表可能有多页）
        foreach ($tables as $table) {
            $lastId = null;
            do {
                $tableResult = $this->backupTable($appId, $sessionId, $table, $volumeSizeMB, $lastId);
                if ($tableResult['code'] !== 0) {
                    $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";
                    if (File::isDirectory($backupDir)) {
                        File::deleteDirectory($backupDir);
                    }
                    Log::error('应用备份失败', ['app_id' => $appId, 'table' => $table, 'error' => $tableResult['message'] ?? '']);
                    return ApiResponse::error(50020, '备份失败：' . ($tableResult['message'] ?? ''));
                }
                $lastId = $tableResult['data']['last_id'] ?? null;
            } while ($tableResult['data']['has_more'] ?? false);
        }

        // Step 3: 完成打包
        return $this->finishBackup($appId, $sessionId);
    }

    /**
     * 第一步：准备备份环境
     *
     * 验证应用是否存在、获取数据表列表、创建临时备份目录。
     * 返回会话 ID（session_id），前端后续步骤需携带此 ID。
     * backupType：full=数据+程序文件（默认）、data=仅数据、app=仅程序文件。
     */
    public function prepareBackup(string $appId, int $volumeSizeMB = 2, string $backupType = 'full'): array
    {
        if (! in_array($backupType, ['full', 'data', 'app'], true)) {
            $backupType = 'full';
        }

        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '应用未安装');
        }

        $appPath = $this->resolveAppPath($app);
        if (! File::isDirectory($appPath)) {
            return ApiResponse::error(50001, '应用目录不存在');
        }

        // 获取应用关联的数据表（仅程序文件备份时跳过）
        $dbTables = [];
        if ($backupType !== 'app') {
            $dbTables = $this->getAppTables($appId, $appPath);
            if (empty($dbTables)) {
                return ApiResponse::error(50020, '未找到应用关联的数据表，无法备份');
            }
        }

        $sessionId = date('YmdHis');
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";

        if (! File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        // 记录备份类型，供后续 finishBackup 步骤读取
        File::put($backupDir . '/.backup_type', $backupType);

        return ApiResponse::success([
            'session_id' => $sessionId,
            'tables' => $dbTables,
            'total_tables' => count($dbTables),
        ], '备份准备完成');
    }

    /**
     * 第二步：备份单个数据表（分页流式写入）
     *
     * 使用 DatabaseBackupHelper::streamTableDataPage 分页备份一张表的一页数据。
     * lastId=null 表示第一页（写入 DDL + 第一页数据），
     * lastId=上一页返回的 last_id 表示后续页（追加写入数据）。
     * 当 has_more=false 时自动将表记录到 .backed_up_tables.json。
     */
    public function backupTable(string $appId, string $sessionId, string $table, int $volumeSizeMB = 2, ?int $lastId = null): array
    {
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";

        if (! File::isDirectory($backupDir)) {
            return ApiResponse::error(50025, '备份会话已过期或目录不存在');
        }

        if (! Schema::hasTable($table)) {
            return ApiResponse::error(50026, "数据表 {$table} 不存在");
        }

        try {
            // 使用 helper 分页备份该表数据
            $result = DatabaseBackupHelper::streamTableDataPage($table, $backupDir, $volumeSizeMB, $lastId);

            // 该表所有页已完成 → 记录到跟踪文件
            if (! $result['has_more']) {
                $this->markTableBackedUp($appId, $sessionId, $table, $result['files']);
            }

            return ApiResponse::success([
                'table' => $table,
                'files' => $result['files'],
                'last_id' => $result['last_id'],
                'total_rows' => $result['total_rows'],
                'page' => $result['page'],
                'has_more' => $result['has_more'],
            ], $result['has_more']
                ? "数据表 {$table} 第 {$result['page']} 页备份完成，继续..."
                : "数据表 {$table} 备份完成");
        } catch (\Throwable $e) {
            Log::error('数据表备份失败', ['table' => $table, 'error' => $e->getMessage()]);
            return ApiResponse::error(50026, "数据表 {$table} 备份失败：" . $e->getMessage());
        }
    }

    /**
     * 标记某表已完整备份到跟踪文件 .backed_up_tables.json
     */
    protected function markTableBackedUp(string $appId, string $sessionId, string $table, array $files): void
    {
        $backupDir = $this->backupBasePath . "/{$appId}/backup_{$sessionId}";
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

        // 读取备份类型（prepare 阶段落盘；缺省按 full 兼容旧会话）
        $backupType = 'full';
        $typeFile = $backupDir . '/.backup_type';
        if (File::exists($typeFile)) {
            $savedType = trim(File::get($typeFile));
            if (in_array($savedType, ['full', 'data', 'app'], true)) {
                $backupType = $savedType;
            }
        }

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
                'backup_type' => $backupType,
                'db_tables' => $tables,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            File::put($backupDir . '/backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // 备份程序文件（full/app 类型；应用目录不存在时仍可打包数据库备份）
            $codeBackedUp = false;
            if ($backupType !== 'data' && File::isDirectory($appPath)) {
                $codeResult = $this->backupCodeFiles($backupDir, $appPath);
                if (! $codeResult) {
                    Log::warning('程序文件备份失败，仅保留数据库备份', ['app_id' => $appId]);
                } else {
                    $codeBackedUp = true;
                }
            } elseif ($backupType !== 'data') {
                Log::warning('应用目录不存在，仅打包数据库备份', ['app_id' => $appId, 'app_path' => $appPath]);
            }

            // 仅程序文件备份必须包含代码，否则视为失败
            if ($backupType === 'app' && ! $codeBackedUp) {
                throw new \RuntimeException('程序文件备份失败，无法完成仅备份程序文件');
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
                'backup_type' => $backupType,
                'file_path' => AppPathHelper::toStorageRelative($zipPath),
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
                'backup_type' => $backupType,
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

        $backupFilePath = $backup->resolveFilePath();
        if (! $backupFilePath || ! File::exists($backupFilePath)) {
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
            if ($zip->open($backupFilePath) !== true) {
                throw new \RuntimeException('无法打开备份文件');
            }
            $zip->extractTo($tempDir);
            $zip->close();

            // 恢复数据库
            $sqlFile = $tempDir . '/db_backup.sql';
            if (File::exists($sqlFile)) {
                $dbResult = $this->restoreDatabase($sqlFile, $backup->db_tables ?? [], $backup->app_id);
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

        $backupFilePath = $backup->resolveFilePath();
        if ($backupFilePath && File::exists($backupFilePath)) {
            File::delete($backupFilePath);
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
     *
     * 排除 .git/ 与 .exportignore 声明的路径：
     * .git/objects/* 在 Windows 下带只读属性，一旦被打进备份包，恢复时清空
     * 应用目录会因只读文件删不掉而失败，导致"代码已删、未能写回"的数据丢失。
     */
    protected function backupCodeFiles(string $backupDir, string $appPath): bool
    {
        try {
            $codeDir = $backupDir . '/code';
            if (! File::isDirectory($codeDir)) {
                File::makeDirectory($codeDir, 0755, true);
            }

            $excludePatterns = $this->readExportIgnorePatterns($appPath);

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

                if ($this->isExcludedPath($relativePath, $excludePatterns)) {
                    continue;
                }

                $destDir = $codeDir . '/' . dirname($relativePath);
                if (! File::isDirectory($destDir)) {
                    File::makeDirectory($destDir, 0755, true);
                }
                $destPath = $codeDir . '/' . $relativePath;
                File::copy($filePath, $destPath);
                // Windows 下 copy 会继承源文件属性，去掉只读确保备份包内容可正常回写
                @chmod($destPath, 0644);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('程序文件备份失败', ['app_path' => $appPath, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * 读取应用 .exportignore 排除规则（一行一个路径前缀模式，# 开头为注释）
     *
     * 与 AppInstallerService::exportPackage 的解析保持一致。
     *
     * @return string[]
     */
    protected function readExportIgnorePatterns(string $appPath): array
    {
        $patterns = [];
        $ignoreFile = rtrim($appPath, '/\\') . '/.exportignore';

        if (! is_file($ignoreFile)) {
            return $patterns;
        }

        $lines = file($ignoreFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $patterns[] = $line;
        }

        return $patterns;
    }

    /**
     * 判断相对路径是否被排除
     *
     * 硬性排除 .git/（版本库，及其只读对象；无论 .exportignore 是否声明）；
     * 其余按 .exportignore 规则匹配：目录模式（以 / 结尾）匹配任意层级的同名目录，
     * 文件模式匹配精确文件名。
     *
     * @param string[] $patterns
     */
    protected function isExcludedPath(string $relativePath, array $patterns): bool
    {
        // 硬性排除：版本库目录及其内部所有内容
        // 覆盖根层（.git/config）与任意层级嵌套（Sub/.git/HEAD、PythonAsr/.git/objects/xx）
        if ($relativePath === '.git'
            || str_starts_with($relativePath, '.git/')
            || str_contains($relativePath, '/.git/')) {
            return true;
        }

        foreach ($patterns as $pattern) {
            if (str_ends_with($pattern, '/')) {
                $dirName = rtrim($pattern, '/');
                if ($relativePath === $dirName
                    || str_starts_with($relativePath, $dirName . '/')
                    || str_contains($relativePath, '/' . $dirName . '/')) {
                    return true;
                }
            } else {
                if ($relativePath === $pattern || str_ends_with($relativePath, '/' . $pattern)) {
                    return true;
                }
            }
        }

        return false;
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
    protected function restoreDatabase(string $sqlFile, array $expectedTables, string $appId = ''): bool
    {
        try {
            $dirPath = dirname($sqlFile);

            // 获取分卷文件列表（自动兼容旧版单文件）
            $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($dirPath);

            // 流式恢复：streamRestore 内部会根据表是否存在决定策略
            // - 表已存在：清空数据 + 只执行 INSERT（保留表结构）
            // - 表不存在：执行全部 DDL + DML（由 SQL 自行建表）
            DatabaseBackupHelper::streamRestore($sqlFiles, $expectedTables);

            // 恢复后验证：缺失的表尝试通过应用迁移重建
            if (! empty($appId)) {
                $this->ensureTablesExist($appId, $expectedTables);
            }

            // 最终验证
            foreach ($expectedTables as $tableName) {
                if (! Schema::hasTable($tableName)) {
                    Log::error('数据库恢复后验证失败：表不存在', ['table' => $tableName]);
                    return false;
                }
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('数据库恢复失败', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * 恢复程序文件
     *
     * 采用「校验 → 暂存 → 原子替换 → 失败回滚」四步，避免"先删后建、删完建不回"
     * 造成应用目录被清空且不可逆（历史事故：应用目录变成空洞，系统整体报错）。
     *
     * 具体约束：
     *  1. 备份代码为空/不存在时直接抛错，绝不动现有目录；
     *  2. 先把新代码完整暂存到同级临时目录，确认写全后再切换；
     *  3. 替换采用 rename（Windows 下即使目录内含只读文件也能整体移动），
     *     仅在 rename 不可用时才回退到「删除后重建」；
     *  4. 任一环节失败，把原目录恢复回去，保证不产生半成品空洞。
     */
    protected function restoreCodeFiles(string $codeDir, string $appPath): void
    {
        // ① 校验：备份代码必须存在且含至少一个文件
        if (! File::isDirectory($codeDir)) {
            throw new \RuntimeException('备份包中缺少程序代码目录，已终止恢复以免清空应用：' . $codeDir);
        }
        $sourceFiles = $this->collectCodeFiles($codeDir);
        if (empty($sourceFiles)) {
            throw new \RuntimeException('备份包中程序代码为空，已终止恢复以免清空应用：' . $codeDir);
        }

        $parentDir = dirname(rtrim($appPath, '/\\'));
        $stagingPath = $parentDir . '/.restore_staging_' . uniqid();
        $rollbackPath = $parentDir . '/.restore_rollback_' . uniqid();

        // ② 暂存：把新代码完整写入临时目录，此阶段不触碰现有应用目录
        try {
            File::makeDirectory($stagingPath, 0755, true);
            foreach ($sourceFiles as $item) {
                $destDir = $stagingPath . '/' . dirname($item['relative']);
                if (! File::isDirectory($destDir)) {
                    File::makeDirectory($destDir, 0755, true);
                }
                $destPath = $stagingPath . '/' . $item['relative'];
                File::copy($item['absolute'], $destPath);
                @chmod($destPath, 0644);
            }
        } catch (\Throwable $e) {
            $this->deleteDirectoryReliably($stagingPath);
            throw new \RuntimeException('恢复暂存失败，应用目录未改动：' . $e->getMessage(), 0, $e);
        }

        // 应用目录原本不存在：直接落位
        if (! File::isDirectory($appPath)) {
            if (! File::moveDirectory($stagingPath, $appPath)) {
                $this->deleteDirectoryReliably($stagingPath);
                throw new \RuntimeException('应用目录落位失败，请检查目录权限后重试：' . $appPath);
            }

            return;
        }

        // ③ 原子替换：先把旧目录整体移走，再把新目录落位
        $rollbackReady = false;
        $replaced = false;
        try {
            $this->deleteDirectoryReliably($rollbackPath);
            if (@rename($appPath, $rollbackPath)) {
                $rollbackReady = true;
                if (@rename($stagingPath, $appPath)) {
                    $replaced = true;
                }
            }
        } catch (\Throwable $e) {
            // 交由下方回滚处理
        }

        if ($replaced) {
            // ④ 成功：清理回滚点
            $this->deleteDirectoryReliably($rollbackPath);

            return;
        }

        // rename 不可用（跨设备等）：回退到「删除后重建」
        if (! $rollbackReady) {
            $this->deleteDirectoryReliably($appPath);
            if (! File::isDirectory($appPath)) {
                if (File::moveDirectory($stagingPath, $appPath)) {
                    return;
                }
                // 落位失败：原目录已删、新目录未就位，交给下方统一抛错
            }
        }

        // ④ 失败：尽最大努力恢复现场，绝不留空洞
        $rolledBack = false;
        if ($rollbackReady && ! File::isDirectory($appPath) && File::isDirectory($rollbackPath)) {
            // 新目录落位失败，把刚移走的原目录还原回去
            $rolledBack = @rename($rollbackPath, $appPath);
        }
        $this->deleteDirectoryReliably($stagingPath);

        if ($rolledBack) {
            throw new \RuntimeException(
                '应用目录替换失败，原目录已还原；可能被其它进程占用，请稍后重试：' . $appPath
            );
        }

        // 原目录已移走且还原不回去：显式告知备份位置，避免用户误以为数据已丢失
        if ($rollbackReady && File::isDirectory($rollbackPath)) {
            throw new \RuntimeException(
                '应用目录替换失败，原目录完整保留在：' . $rollbackPath
                . ' —— 请稍后将该目录改名回 ' . $appPath . ' 后重试'
            );
        }

        throw new \RuntimeException(
            '应用目录替换失败，且原目录可能未能完整清除；请检查后重试：' . $appPath
        );
    }

    /**
     * 收集目录下全部文件（返回绝对路径 + 相对路径）
     *
     * @return array<int, array{absolute: string, relative: string}>
     */
    protected function collectCodeFiles(string $dir): array
    {
        $dirReal = realpath($dir);
        if ($dirReal === false) {
            return [];
        }

        $result = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dirReal, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $absolute = $file->getRealPath();
            $relative = str_replace('\\', '/', substr($absolute, strlen($dirReal) + 1));
            $result[] = ['absolute' => $absolute, 'relative' => $relative];
        }

        return $result;
    }

    /**
     * 可靠删除目录
     *
     * Windows 下两类删除失败必须都覆盖：
     *  - 文件被进程占用（sharing violation），短暂等待后重试跨越占用窗口；
     *  - 文件带只读属性（如 .git/objects/*），@unlink 会静默失败并留下垃圾目录，
     *    故删除前统一清除只读位。
     */
    protected function deleteDirectoryReliably(string $directory, int $attempts = 3): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            $this->clearReadOnlyRecursively($directory);
            File::deleteDirectory($directory);
            if (! File::isDirectory($directory)) {
                return;
            }
            usleep(300000);
        }
    }

    /**
     * 递归清除只读属性
     *
     * Windows 下只读文件无法被 @unlink 删除；git 对象默认只读，
     * 这是"应用目录清不掉"的直接原因。
     */
    protected function clearReadOnlyRecursively(string $directory): void
    {
        if (! File::isDirectory($directory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @chmod($item->getPathname(), 0755);
            } else {
                @chmod($item->getPathname(), 0644);
            }
        }
        @chmod($directory, 0755);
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
            $backupFilePath = $backup->resolveFilePath();
            if ($backupFilePath && File::exists($backupFilePath)) {
                File::delete($backupFilePath);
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

        $backupFilePath = $backup->resolveFilePath();
        if (! $backupFilePath || ! File::exists($backupFilePath)) {
            return null;
        }

        return $backupFilePath;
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

            // 验证备份包结构：数据备份与程序文件至少包含其一
            $hasManifest = File::exists($tempDir . '/backup_manifest.json');
            $hasDbSql = File::exists($tempDir . '/db_backup.sql');
            $hasCode = File::isDirectory($tempDir . '/code');

            if (! $hasDbSql && ! $hasCode) {
                throw new \RuntimeException('备份包无效：缺少数据库备份和程序文件');
            }

            // 读取备份清单获取表列表
            $importTables = [];
            if ($hasManifest) {
                $manifest = json_decode(File::get($tempDir . '/backup_manifest.json'), true);
                $importTables = $manifest['db_tables'] ?? [];
            }

            // 恢复数据库（仅数据/全量备份包含 db_backup.sql）
            if ($hasDbSql) {
                $sqlFile = $tempDir . '/db_backup.sql';
                $dbResult = $this->restoreDatabaseFromImport($sqlFile, $importTables, $appId);
            }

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
     * 分步恢复 - 第一步：准备
     *
     * 解压备份包、读取清单获取表列表，按表拆分SQL文件，
     * 返回 session_id 供后续步骤使用。
     */
    public function prepareRestore(string $appId, ?int $backupId = null, ?string $localFileName = null): array
    {
        set_time_limit(0);

        // 验证目标应用存在
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '目标应用未安装');
        }

        // 确定备份文件路径
        $zipPath = null;
        if ($backupId) {
            $backup = AppBackup::find($backupId);
            if (! $backup || $backup->status !== 1) {
                return ApiResponse::error(50022, '备份记录不存在或状态异常');
            }
            $backupFilePath = $backup->resolveFilePath();
            if (! $backupFilePath || ! File::exists($backupFilePath)) {
                return ApiResponse::error(50023, '备份文件不存在');
            }
            $zipPath = $backupFilePath;
        } elseif ($localFileName) {
            if (str_contains($localFileName, '/') || str_contains($localFileName, '\\') || str_contains($localFileName, '..')) {
                return ApiResponse::error(40001, '文件名不合法');
            }
            $filePath = $this->backupBasePath . "/{$appId}/{$localFileName}";
            if (! File::exists($filePath)) {
                return ApiResponse::error(50023, '备份文件不存在');
            }
            if (strtolower(pathinfo($localFileName, PATHINFO_EXTENSION)) !== 'zip') {
                return ApiResponse::error(40001, '仅支持 .zip 格式的备份包');
            }
            $zipPath = $filePath;
        } else {
            return ApiResponse::error(40001, '未指定恢复来源');
        }

        // 解压到临时目录
        $sessionId = 'restore_' . time() . '_' . mt_rand(1000, 9999);
        $tempDir = $this->backupBasePath . "/{$appId}/temp_{$sessionId}";
        File::makeDirectory($tempDir, 0755, true);

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            File::deleteDirectory($tempDir);
            return ApiResponse::error(50024, '无法打开备份文件，可能已损坏');
        }
        $zip->extractTo($tempDir);
        $zip->close();

        // 验证备份包结构：数据库备份与程序文件至少包含其一
        $hasDbSql = File::exists($tempDir . '/db_backup.sql');
        if (! $hasDbSql && ! File::isDirectory($tempDir . '/code')) {
            File::deleteDirectory($tempDir);
            return ApiResponse::error(50024, '备份包无效：缺少数据库备份和程序文件');
        }

        // 读取清单获取表列表
        $tables = [];
        if (File::exists($tempDir . '/backup_manifest.json')) {
            $manifest = json_decode(File::get($tempDir . '/backup_manifest.json'), true);
            $tables = $manifest['db_tables'] ?? [];
        }
        if (empty($tables)) {
            $tables = $this->parseTablesFromSqlFiles($tempDir);
        }

        // 按表拆分SQL文件到独立目录，避免 restoreTableStep 重复扫描大文件
        $tableLineCounts = $this->splitSqlByTable($tempDir);

        // 调试日志：记录prepareRestore结果
        $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($tempDir);
        $sqlFileSizes = [];
        foreach ($sqlFiles as $sf) {
            $sqlFileSizes[basename($sf)] = file_exists($sf) ? filesize($sf) : 0;
        }
        Log::info('prepareRestore 准备完成', [
            'app_id' => $appId,
            'session_id' => $sessionId,
            'manifest_tables' => $tables,
            'table_line_counts' => $tableLineCounts,
            'sql_files' => $sqlFileSizes,
            'has_code' => File::isDirectory($tempDir . '/code'),
        ]);

        // 保存恢复会话信息
        $sessionInfo = [
            'app_id' => $appId,
            'backup_id' => $backupId,
            'local_file_name' => $localFileName,
            'zip_path' => $zipPath,
            'temp_dir' => $tempDir,
            'tables' => $tables,
            'table_line_counts' => $tableLineCounts,
            'has_db_sql' => $hasDbSql,
            'has_code' => File::isDirectory($tempDir . '/code'),
            'created_at' => date('Y-m-d H:i:s'),
        ];
        File::put($tempDir . '/.restore_session.json', json_encode($sessionInfo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return ApiResponse::success([
            'session_id' => $sessionId,
            'tables' => $tables,
            'total_tables' => count($tables),
            'has_db_sql' => $sessionInfo['has_db_sql'],
            'has_code' => $sessionInfo['has_code'],
        ], '恢复准备完成');
    }

    /**
     * 按表拆分SQL文件
     *
     * 将 db_backup.sql 等大文件按表拆分为 tables/{table_name}.sql，
     * 每个 INSERT 语句单独一行，方便 restoreTableStep 按行读取执行。
     *
     * @return array 表名 => 行数 的映射
     */
    protected function splitSqlByTable(string $tempDir): array
    {
        $tablesDir = $tempDir . '/tables';
        if (! File::isDirectory($tablesDir)) {
            File::makeDirectory($tablesDir, 0755, true);
        }

        $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($tempDir);
        $tableFiles = []; // [table_name => resource]

        foreach ($sqlFiles as $sqlFilePath) {
            if (! file_exists($sqlFilePath)) {
                continue;
            }

            $fh = fopen($sqlFilePath, 'r');
            if ($fh === false) {
                continue;
            }

            try {
                $buffer = '';
                $inSingleQuote = false;
                $inDoubleQuote = false;
                $prevChar = '';
                $currentTable = null;

                while (! feof($fh)) {
                    $chunk = fread($fh, 1048576);
                    if ($chunk === false || $chunk === '') {
                        break;
                    }

                    for ($i = 0; $i < strlen($chunk); $i++) {
                        $char = $chunk[$i];

                        // 处理转义
                        if ($prevChar === '\\' && ($char === "'" || $char === '"' || $char === '\\')) {
                            $buffer .= $char;
                            $prevChar = '';
                            continue;
                        }

                        // 跟踪引号状态
                        if ($char === "'" && ! $inDoubleQuote) {
                            $inSingleQuote = ! $inSingleQuote;
                        } elseif ($char === '"' && ! $inSingleQuote) {
                            $inDoubleQuote = ! $inDoubleQuote;
                        }

                        // 遇到语句结束符
                        if ($char === ';' && ! $inSingleQuote && ! $inDoubleQuote) {
                            $buffer .= $char;
                            $statement = trim($buffer);

                            if (! empty($statement)) {
                                $detectedTable = $this->detectTableFromStatement($statement);
                                if ($detectedTable) {
                                    $currentTable = $detectedTable;

                                    // 懒创建文件句柄
                                    if (! isset($tableFiles[$currentTable])) {
                                        $safeName = preg_replace('/[^a-zA-Z0-9_]/', '_', $currentTable);
                                        $tableFiles[$currentTable] = fopen($tablesDir . '/' . $safeName . '.sql', 'w');
                                    }

                                    // 直接写入完整语句，streamParseSql 会正确解析多行语句
                                    fwrite($tableFiles[$currentTable], $statement . "\n");
                                } elseif ($currentTable) {
                                    // 属于当前表的语句（如 INSERT 续行），追加到该表文件
                                    if (isset($tableFiles[$currentTable])) {
                                        fwrite($tableFiles[$currentTable], $statement . "\n");
                                    }
                                }
                            }

                            $buffer = '';
                            $prevChar = '';
                            continue;
                        }

                        $buffer .= $char;
                        $prevChar = $char;
                    }
                }
            } finally {
                fclose($fh);
            }
        }

        // 关闭所有文件句柄，统计每个表的语句数
        // 用 streamParseSql 统计语句数（而非 fgets 行数），因为语句可能跨多行
        $tableLineCounts = [];
        foreach ($tableFiles as $tableName => $fh) {
            if (is_resource($fh)) {
                fclose($fh);
            }
            $safeName = preg_replace('/[^a-zA-Z0-9_]/', '_', $tableName);
            $countFile = $tablesDir . '/' . $safeName . '.sql';
            $stmtCount = 0;
            $cfh = fopen($countFile, 'r');
            if ($cfh !== false) {
                foreach (DatabaseBackupHelper::streamParseSql($cfh) as $stmt) {
                    $stmtCount++;
                }
                fclose($cfh);
            }
            $tableLineCounts[$tableName] = $stmtCount;
        }

        // 调试日志：记录拆分结果
        Log::info('splitSqlByTable 拆分结果', [
            'tables' => $tableLineCounts,
            'total_statements' => array_sum($tableLineCounts),
        ]);

        return $tableLineCounts;
    }

    /**
     * 从SQL语句检测表名
     */
    protected function detectTableFromStatement(string $statement): ?string
    {
        // DROP TABLE `table_name` / DROP TABLE IF EXISTS `table_name`
        if (preg_match('/DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $m)) {
            return $m[1];
        }
        // CREATE TABLE `table_name` / CREATE TABLE IF NOT EXISTS `table_name`
        if (preg_match('/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i', $statement, $m)) {
            return $m[1];
        }
        // INSERT INTO `table_name`
        if (preg_match('/INSERT\s+INTO\s+`?(\w+)`?/i', $statement, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * 分步恢复 - 第二步：恢复单个数据表
     *
     * 从拆分后的表级SQL文件中用 streamParseSql 流式解析完整SQL语句执行，
     * 每次最多执行 max_statements 条SQL（默认200），返回 offset 供下次续传。
     * 使用 streamParseSql 而非 fgets 逐行读取，确保多行SQL语句（如 CREATE TABLE）
     * 不会被拆分成碎片。
     */
    public function restoreTableStep(string $appId, string $sessionId, string $table, int $offset = 0, int $maxStatements = 2000): array
    {
        set_time_limit(0);

        $tempDir = $this->backupBasePath . "/{$appId}/temp_{$sessionId}";
        if (! File::isDirectory($tempDir)) {
            return ApiResponse::error(50025, '恢复会话已过期或目录不存在');
        }

        // 从会话信息获取预计算的行数
        $sessionFile = $tempDir . '/.restore_session.json';
        $totalLines = 0;
        if (File::exists($sessionFile)) {
            $sessionInfo = json_decode(File::get($sessionFile), true);
            $totalLines = $sessionInfo['table_line_counts'][$table] ?? 0;
        }

        try {
            // 读取拆分后的表级SQL文件
            $safeName = preg_replace('/[^a-zA-Z0-9_]/', '_', $table);
            $tableSqlFile = $tempDir . '/tables/' . $safeName . '.sql';

            if (! File::exists($tableSqlFile)) {
                $this->markTableRestored($appId, $sessionId, $table);
                return ApiResponse::success([
                    'table' => $table,
                    'offset' => 0,
                    'has_more' => false,
                ], "数据表 {$table} 无数据，跳过");
            }

            // 首次恢复该表（offset=0）：先清空数据
            // 放在 SQL 文件存在性检查之后，避免清空了表却没有数据可恢复
            if ($offset === 0) {
                DB::statement('SET FOREIGN_KEY_CHECKS = 0');
                if (Schema::hasTable($table)) {
                    // 表已存在，清空数据保留表结构（只恢复数据）
                    DB::statement("TRUNCATE TABLE `{$table}`");
                }
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }

            // 判断目标表是否已存在（用于跳过 DDL 语句）
            $tableExists = Schema::hasTable($table);

            // 用 streamParseSql 流式解析完整SQL语句，避免 fgets 把多行语句拆碎
            $fh = fopen($tableSqlFile, 'r');
            if ($fh === false) {
                return ApiResponse::error(50024, "无法打开表 {$table} 的SQL文件");
            }

            $executed = 0;
            $skipped = 0;
            $currentOffset = $offset;
            $stmtIndex = 0;
            $insertBatch = [];      // INSERT 批量缓冲
            $insertBatchSize = 200; // 每批最多 200 条 INSERT

            try {
                foreach (DatabaseBackupHelper::streamParseSql($fh) as $statement) {
                    // 跳过 offset 之前的语句
                    if ($stmtIndex < $offset) {
                        $stmtIndex++;
                        continue;
                    }

                    // 已达到批次上限，直接结束
                    if ($executed >= $maxStatements) {
                        break;
                    }

                    // 表已存在时，跳过 DROP TABLE 和 CREATE TABLE 语句
                    if ($tableExists && preg_match('/^\s*(DROP\s+TABLE|CREATE\s+TABLE)/i', $statement)) {
                        $stmtIndex++;
                        $skipped++;
                        $currentOffset = $stmtIndex;
                        continue;
                    }

                    // INSERT 语句加入批量缓冲，非 INSERT 语句立即执行
                    if (preg_match('/^\s*INSERT\s+INTO/i', $statement)) {
                        $insertBatch[] = $statement;
                    } else {
                        // 执行非 INSERT 语句前，先刷新 INSERT 缓冲
                        $this->flushInsertBatch($insertBatch, $table);
                        $executed += count($insertBatch);
                        $insertBatch = [];

                        try {
                            DB::unprepared($statement);
                        } catch (\Throwable $e) {
                            Log::warning('恢复SQL执行失败（已跳过）', [
                                'table' => $table,
                                'stmt_index' => $stmtIndex,
                                'error' => $e->getMessage(),
                                'sql' => mb_substr($statement, 0, 200),
                            ]);
                        }
                        $executed++;
                    }

                    $currentOffset = $stmtIndex + 1;
                    $stmtIndex++;

                    // INSERT 缓冲满时刷新
                    if (count($insertBatch) >= $insertBatchSize) {
                        $this->flushInsertBatch($insertBatch, $table);
                        $executed += count($insertBatch);
                        $insertBatch = [];
                    }
                }
            } finally {
                // 刷新剩余 INSERT 缓冲
                if (! empty($insertBatch)) {
                    $this->flushInsertBatch($insertBatch, $table);
                    $executed += count($insertBatch);
                }
                fclose($fh);
            }

            // 调试日志：记录每批次执行情况
            Log::info('restoreTableStep 执行批次', [
                'table' => $table,
                'offset' => $offset,
                'total_lines' => $totalLines,
                'executed' => $executed,
                'skipped_ddl' => $skipped,
                'current_offset' => $currentOffset,
                'has_more' => $currentOffset < $totalLines,
                'table_exists' => $tableExists,
                'sql_file' => $tableSqlFile,
                'sql_file_size' => file_exists($tableSqlFile) ? filesize($tableSqlFile) : 0,
            ]);

            $hasMore = $currentOffset < $totalLines;

            if (! $hasMore) {
                $this->markTableRestored($appId, $sessionId, $table);
            }

            return ApiResponse::success([
                'table' => $table,
                'offset' => $currentOffset,
                'total' => $totalLines,
                'executed' => $executed,
                'has_more' => $hasMore,
            ], $hasMore ? "数据表 {$table} 恢复中 ({$currentOffset}/{$totalLines})" : "数据表 {$table} 恢复完成");
        } catch (\Throwable $e) {
            Log::error('数据表恢复失败', ['table' => $table, 'error' => $e->getMessage()]);
            return ApiResponse::error(50026, "数据表 {$table} 恢复失败：" . $e->getMessage());
        }
    }

    /**
     * 批量执行 INSERT 语句缓冲
     *
     * 将多条 INSERT 语句合并为一次 DB::unprepared() 调用，
     * 大幅减少 MySQL 往返次数，提升恢复速度。
     */
    protected function flushInsertBatch(array &$batch, string $table): void
    {
        if (empty($batch)) {
            return;
        }
        try {
            DB::unprepared(implode("\n", $batch));
        } catch (\Throwable $e) {
            Log::warning('批量INSERT执行失败（已跳过）', [
                'table' => $table,
                'batch_size' => count($batch),
                'error' => $e->getMessage(),
                'first_sql' => mb_substr($batch[0], 0, 200),
            ]);
        }
    }

    /**
     * 分步恢复 - 第三步：完成恢复
     *
     * 恢复程序文件、清理临时目录、记录日志。
     *
     * @param string $appId 目标应用ID
     * @param string $sessionId 恢复会话ID
     */
    public function finishRestore(string $appId, string $sessionId): array
    {
        set_time_limit(0);

        $tempDir = $this->backupBasePath . "/{$appId}/temp_{$sessionId}";
        if (! File::isDirectory($tempDir)) {
            return ApiResponse::error(50025, '恢复会话已过期或目录不存在');
        }

        $sessionFile = $tempDir . '/.restore_session.json';
        if (! File::exists($sessionFile)) {
            File::deleteDirectory($tempDir);
            return ApiResponse::error(50025, '恢复会话信息丢失');
        }

        $sessionInfo = json_decode(File::get($sessionFile), true);

        try {
            $app = AppModel::where('app_id', $appId)->first();

            // 恢复程序文件
            $codeDir = $tempDir . '/code';
            if (File::isDirectory($codeDir) && $app) {
                $appPath = $this->resolveAppPath($app);
                if (File::isDirectory($appPath)) {
                    $this->restoreCodeFiles($codeDir, $appPath);
                }
            }

            // 恢复后验证：检查所有期望的表是否存在，缺失则运行应用迁移建表
            $this->ensureTablesExist($appId, $sessionInfo['tables'] ?? []);

            // 清理临时目录
            File::deleteDirectory($tempDir);

            // 记录恢复日志
            if ($app) {
                $backupId = $sessionInfo['backup_id'] ?? null;
                $localFileName = $sessionInfo['local_file_name'] ?? null;
                $fileSize = 0;

                if ($backupId) {
                    $backup = AppBackup::find($backupId);
                    $fileSize = $backup ? $backup->file_size : 0;
                } elseif ($localFileName) {
                    $filePath = $this->backupBasePath . "/{$appId}/{$localFileName}";
                    if (File::exists($filePath)) {
                        $fileSize = File::size($filePath);
                    }
                }

                AppBackup::create([
                    'app_id' => $appId,
                    'app_name' => $app->name,
                    'app_version' => $app->version,
                    'backup_type' => 'import',
                    'file_path' => '',
                    'file_size' => $fileSize,
                    'db_tables' => $sessionInfo['tables'] ?? [],
                    'status' => 1,
                    'operator_id' => Auth::guard('admin')->id(),
                ]);
            }

            return ApiResponse::success(null, '恢复完成');
        } catch (\Throwable $e) {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
            Log::error('恢复完成步骤失败', ['app_id' => $appId, 'error' => $e->getMessage()]);
            return ApiResponse::error(50024, '恢复完成失败：' . $e->getMessage());
        }
    }

    /**
     * 标记表已恢复到跟踪文件
     */
    protected function markTableRestored(string $appId, string $sessionId, string $table): void
    {
        $tempDir = $this->backupBasePath . "/{$appId}/temp_{$sessionId}";
        $trackFile = $tempDir . '/.restored_tables.json';
        $restored = [];
        if (File::exists($trackFile)) {
            $restored = json_decode(File::get($trackFile), true) ?: [];
        }
        $restored[] = [
            'table' => $table,
            'restored_at' => date('Y-m-d H:i:s'),
        ];
        File::put($trackFile, json_encode($restored, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    /**
     * 从SQL文件解析表名（兜底方案）
     */
    protected function parseTablesFromSqlFiles(string $dir): array
    {
        $tables = [];
        $sqlFiles = glob($dir . '/*.sql');
        foreach ($sqlFiles as $sqlFile) {
            $content = file_get_contents($sqlFile);
            if (preg_match_all("/CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?(\w+)`?/i", $content, $matches)) {
                $tables = array_merge($tables, $matches[1]);
            }
        }
        return array_values(array_unique($tables));
    }

    /**
     * 上传统份文件到服务器本地目录
     *
     * 仅将上传的 .zip 文件保存到 storage/app_backups/{appId}/ 目录，
     * 不执行恢复，返回保存后的文件名供分步恢复使用。
     */
    public function uploadBackupFile(string $appId, \Illuminate\Http\UploadedFile $file): array
    {
        if (! $file->isValid() || strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return ApiResponse::error(40001, '仅支持 .zip 格式的备份包');
        }

        $dir = $this->backupBasePath . "/{$appId}";
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        // 生成唯一文件名避免冲突
        $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $fileName = $originalName . '_' . date('YmdHis') . '.zip';
        $file->move($dir, $fileName);

        return ApiResponse::success([
            'file_name' => $fileName,
            'file_size' => File::size($dir . '/' . $fileName),
        ], '文件上传成功');
    }

    /**
     * 列出服务器本地备份目录中的 .zip 文件
     *
     * 扫描 storage/app_backups/{appId}/ 目录下的所有 .zip 文件，
     * 返回文件名、大小、修改时间等信息，供前端选择后直接恢复。
     */
    public function listLocalBackupFiles(string $appId): array
    {
        $dir = $this->backupBasePath . "/{$appId}";

        if (! File::isDirectory($dir)) {
            return ApiResponse::success([], '目录不存在');
        }

        $files = [];
        $zipFiles = File::glob($dir . '/*.zip');

        foreach ($zipFiles as $filePath) {
            $fileName = basename($filePath);
            $files[] = [
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => File::size($filePath),
                'modified_time' => date('Y-m-d H:i:s', File::lastModified($filePath)),
            ];
        }

        // 按修改时间倒序
        usort($files, function ($a, $b) {
            return strcmp($b['modified_time'], $a['modified_time']);
        });

        return ApiResponse::success($files);
    }

    /**
     * 从服务器本地备份文件恢复应用
     *
     * 直接读取 storage/app_backups/{appId}/ 下的 .zip 文件进行恢复，
     * 无需上传，规避 413 Request Entity Too Large 问题。
     *
     * @param string $appId 目标应用ID
     * @param string $fileName 备份文件名（仅文件名，不含路径）
     */
    public function importLocalBackup(string $appId, string $fileName): array
    {
        set_time_limit(0);

        // 安全检查：文件名不允许包含路径分隔符
        if (str_contains($fileName, '/') || str_contains($fileName, '\\') || str_contains($fileName, '..')) {
            return ApiResponse::error(40001, '文件名不合法');
        }

        // 验证目标应用存在
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            return ApiResponse::error(50006, '目标应用未安装');
        }

        // 验证文件存在
        $filePath = $this->backupBasePath . "/{$appId}/{$fileName}";
        if (! File::exists($filePath)) {
            return ApiResponse::error(50023, '备份文件不存在');
        }

        // 验证文件格式
        if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'zip') {
            return ApiResponse::error(40001, '仅支持 .zip 格式的备份包');
        }

        $tempDir = $this->backupBasePath . "/{$appId}/temp_import_" . time();
        File::makeDirectory($tempDir, 0755, true);

        try {
            // 解压备份包
            $zip = new ZipArchive;
            if ($zip->open($filePath) !== true) {
                throw new \RuntimeException('无法打开备份文件，可能已损坏或不是有效的ZIP文件');
            }
            $zip->extractTo($tempDir);
            $zip->close();

            // 验证备份包结构：数据备份与程序文件至少包含其一
            $hasManifest = File::exists($tempDir . '/backup_manifest.json');
            $hasDbSql = File::exists($tempDir . '/db_backup.sql');
            $hasCode = File::isDirectory($tempDir . '/code');

            if (! $hasDbSql && ! $hasCode) {
                throw new \RuntimeException('备份包无效：缺少数据库备份和程序文件');
            }

            // 读取备份清单获取表列表
            $importTables = [];
            if ($hasManifest) {
                $manifest = json_decode(File::get($tempDir . '/backup_manifest.json'), true);
                $importTables = $manifest['db_tables'] ?? [];
            }

            // 恢复数据库（仅包含数据备份的包）
            if ($hasDbSql) {
                $sqlFile = $tempDir . '/db_backup.sql';
                $dbResult = $this->restoreDatabaseFromImport($sqlFile, $importTables, $appId);
            }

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
                'file_size' => File::size($filePath),
                'db_tables' => $importTables,
                'status' => 1,
                'operator_id' => Auth::guard('admin')->id(),
            ]);

            return ApiResponse::success(null, '从本地备份文件恢复成功');
        } catch (\Throwable $e) {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
            Log::error('本地备份导入失败', ['app_id' => $appId, 'file' => $fileName, 'error' => $e->getMessage()]);

            return ApiResponse::error(50024, '导入失败：' . $e->getMessage());
        }
    }

    /**
     * 从导入的SQL文件恢复数据库（委托 restoreDatabase 处理）
     */
    protected function restoreDatabaseFromImport(string $sqlFile, array $expectedTables, string $appId = ''): bool
    {
        return $this->restoreDatabase($sqlFile, $expectedTables, $appId);
    }

    /**
     * 解析应用目录绝对路径
     *
     * 相对路径基于项目根拼接；存量绝对路径当前环境存在则直接使用，
     * 不存在（换服务器残留旧路径）自动回退到项目内标准应用目录
     * （与 AppInstallerService::resolveAppPath 保持一致）。
     */
    protected function resolveAppPath(AppModel $app): string
    {
        return AppPathHelper::appDir($app->path, 'app/Apps/' . app_id_to_class_name($app->app_id));
    }

    /**
     * 恢复后验证：检查期望的表是否存在，缺失则运行应用迁移建表
     *
     * 如果部分表在恢复过程中未能通过 SQL 创建成功（如 MySQL 版本差异、
     * 字符集不兼容等），则通过应用的 Install::runMigrations() 重建缺失的表。
     * 已存在的表不受影响（迁移内部会检查表是否已存在）。
     */
    protected function ensureTablesExist(string $appId, array $expectedTables): void
    {
        if (empty($expectedTables)) {
            return;
        }

        // 检查缺失的表
        $missingTables = [];
        foreach ($expectedTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                $missingTables[] = $tableName;
            }
        }

        if (empty($missingTables)) {
            return;
        }

        Log::warning('恢复后检测到缺失的表，尝试通过应用迁移重建', [
            'app_id' => $appId,
            'missing_tables' => $missingTables,
        ]);

        // 尝试通过应用的 Install 类运行迁移
        $app = AppModel::where('app_id', $appId)->first();
        if (! $app) {
            Log::error('无法运行迁移：应用未找到', ['app_id' => $appId]);
            return;
        }

        $appPath = $this->resolveAppPath($app);
        $manifest = $app->manifest ?? [];
        $className = $manifest['install'] ?? 'Install';
        $fullClass = 'App\\Apps\\' . app_id_to_class_name($appId) . "\\{$className}";

        if (class_exists($fullClass)) {
            $instance = new $fullClass;
            // 优先调用 upgrade 方法（它会执行迁移），其次调用 install
            if (method_exists($instance, 'upgrade')) {
                $instance->upgrade($app->version ?? '', $app->version ?? '');
            } elseif (method_exists($instance, 'install')) {
                $instance->install();
            }
        }

        // 再次验证
        $stillMissing = [];
        foreach ($missingTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                $stillMissing[] = $tableName;
            }
        }

        if (! empty($stillMissing)) {
            Log::error('迁移重建后表仍然缺失', [
                'app_id' => $appId,
                'still_missing' => $stillMissing,
            ]);
        } else {
            Log::info('缺失的表已通过迁移成功重建', [
                'app_id' => $appId,
                'tables' => $missingTables,
            ]);
        }
    }
}
