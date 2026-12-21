<?php

namespace App\Apps\Versionmgr\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class BackupService
{
    /** 应用数据表前缀基串：app_{app_id}_ */
    protected const APP_TABLE_PREFIX = 'app_';

    /**
     * 框架自身的 app_ 前缀系统表
     *
     * 这些表虽以 app_ 开头，但属系统表（应用安装备份记录、应用依赖、应用操作日志），
     * 需保留在升级备份范围内。
     */
    protected const SYSTEM_APP_PREFIXED_TABLES = [
        'app_backups',
        'app_dependencies',
        'app_operation_logs',
    ];

    protected string $backupBasePath;

    protected string $codeBasePath;

    public function __construct()
    {
        $this->backupBasePath = storage_path('app_versionmgr/backups');
        $this->codeBasePath = base_path();
    }

    /**
     * 创建升级前备份
     *
     * @param callable|null $onProgress 进度回调 function (int $percent, string $message)，percent 为备份内部进度 0-100
     */
    public function createBackup(string $version, array $upgradeJson, ?callable $onProgress = null): ?string
    {
        $timestamp = date('YmdHis');
        $backupDir = $this->backupBasePath . "/backup_{$version}_{$timestamp}";

        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $files = $upgradeJson['files'] ?? [];
        $codeBackupResult = $this->backupCodeFiles($backupDir, $files, $onProgress);

        // 升级只改动系统表（框架迁移），应用表（app_{app_id}_ 前缀）的业务数据
        // 与本轮升级无关，纳入备份既会让备份体积随业务数据增长，回滚时还会把
        // 升级期间新增的业务数据一并覆盖掉，故备份范围限定为系统表。
        $systemTables = $this->getSystemTables();
        $dbBackupResult = $this->backupDatabase($backupDir, $onProgress, $systemTables);

        $manifest = [
            'version' => $version,
            'timestamp' => $timestamp,
            'code_backup' => $codeBackupResult,
            'db_backup' => $dbBackupResult,
            // 备份范围标记与表清单：恢复时据此确认「只回滚系统表」，
            // 旧版本创建的全量库备份没有该字段，恢复时会被跳过
            'db_scope' => 'system',
            'db_tables' => $systemTables,
            'files' => $files,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        File::put($backupDir . '/backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $zipPath = $this->packageBackup($backupDir, $version, $timestamp, $onProgress);

        if ($zipPath) {
            File::deleteDirectory($backupDir);
        }

        $this->cleanupOldBackups();

        return $zipPath;
    }

    protected function backupCodeFiles(string $backupDir, array $files, ?callable $onProgress = null): bool
    {
        $modifyFiles = $files['modify'] ?? [];
        $deleteFiles = $files['delete'] ?? [];
        $allFiles = array_merge($modifyFiles, $deleteFiles);

        if (empty($allFiles)) {
            return true;
        }

        $codeBackupDir = $backupDir . '/code';
        $backedUp = 0;
        $total = count($allFiles);
        $lastPercent = -1;

        foreach ($allFiles as $index => $relativePath) {
            $fullPath = $this->codeBasePath . '/' . $relativePath;

            if (File::exists($fullPath)) {
                $destDir = $codeBackupDir . '/' . dirname($relativePath);
                if (!File::isDirectory($destDir)) {
                    File::makeDirectory($destDir, 0755, true);
                }
                File::copy($fullPath, $codeBackupDir . '/' . $relativePath);
                $backedUp++;
            }

            // 代码备份占总备份进度的 0-25%
            $percent = (int) floor(($index + 1) * 25 / $total);
            if ($percent !== $lastPercent) {
                $lastPercent = $percent;
                $this->emitProgress($onProgress, $percent, '正在备份代码文件（' . ($index + 1) . "/{$total}）...");
            }
        }

        return $backedUp > 0 || empty($allFiles);
    }

    /**
     * 备份指定数据表
     *
     * @param array         $tables     待备份表清单（系统表），由 getSystemTables() 提供
     * @param callable|null $onProgress 进度回调
     */
    protected function backupDatabase(string $backupDir, ?callable $onProgress = null, array $tables = []): bool
    {
        try {
            $sqlFile = $backupDir . '/db_backup.sql';

            // 无系统表可备份（异常环境）时保留空备份文件，交由调用方按 manifest 判断
            if (empty($tables)) {
                Log::warning('系统表清单为空，跳过数据库备份');
                File::put($sqlFile, "-- Database Backup\n-- 未匹配到系统表，本次未备份数据库\n");

                return false;
            }

            // 非 MySQL 驱动（如测试用的 sqlite）无 mysqldump 可用，直接走 Laravel 导出
            if (DB::connection()->getDriverName() !== 'mysql') {
                return $this->backupDatabaseWithLaravel($backupDir, $onProgress, $tables);
            }

            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host', '127.0.0.1');
            $port = config('database.connections.mysql.port', 3306);

            // 表名只允许常规标识符字符，杜绝拼接进命令时被注入
            // 注意：不能给表名加反引号——Windows cmd 下反引号是普通字符（会被 mysqldump
            // 当成表名的一部分，报 Couldn't find table），Linux shell 下反引号还会触发
            // 命令替换，故只传裸表名
            $tableArgs = '';
            foreach ($tables as $table) {
                $table = (string) $table;
                if (! preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                    Log::warning('跳过表名不合法的表', ['table' => $table]);
                    continue;
                }
                $tableArgs .= ' ' . $table;
            }

            if ($tableArgs === '') {
                File::put($sqlFile, "-- Database Backup\n-- 系统表名全部不合法，本次未备份数据库\n");

                return false;
            }

            // 选项必须写在数据库名之前：db_name 之后的参数会被 mysqldump 当作表名解析
            $auth = sprintf(
                '-h%s -P%s -u%s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username)
            );
            if ($password) {
                $auth .= ' -p' . escapeshellarg($password);
            }

            // --set-gtid-purged=OFF：显式指定表清单属于部分导出，默认会带上
            // SET @@GLOBAL.GTID_PURGED，导致恢复时报 GTID 冲突，故关闭
            // stderr 单独落文件：合并进 SQL 文件会写入 "mysqldump: [Warning] ..."
            // 之类的提示行，恢复导入时会被 mysql 客户端当作非法语句
            $errorFile = $backupDir . '/db_backup.err.log';
            $command = sprintf(
                'mysqldump %s --single-transaction --quick --no-tablespaces --set-gtid-purged=OFF %s%s > "%s" 2> "%s"',
                $auth,
                escapeshellarg($database),
                $tableArgs,
                $sqlFile,
                $errorFile
            );

            if (!function_exists('exec')) {
                Log::warning('exec 函数不可用，使用 Laravel 方式备份数据库');
                return $this->backupDatabaseWithLaravel($backupDir, $onProgress, $tables);
            }

            $this->emitProgress($onProgress, 25, '正在备份系统数据表（mysqldump，共 ' . count($tables) . ' 张表）...');

            // 使用 proc_open 在 mysqldump 运行期间轮询输出文件大小上报进度，
            // 避免整个数据库备份期间界面完全无变化
            if (function_exists('proc_open')) {
                $returnCode = $this->runDumpWithProgress($command, $sqlFile, $onProgress, $tables);
            } else {
                \exec($command, $output, $returnCode);
            }

            if ($returnCode !== 0 || !File::exists($sqlFile) || File::size($sqlFile) === 0) {
                Log::warning('数据库备份失败，尝试使用Laravel方式备份', [
                    'return_code' => $returnCode,
                    'stderr' => File::exists($errorFile) ? trim(File::get($errorFile)) : '',
                ]);
                File::delete($errorFile);

                return $this->backupDatabaseWithLaravel($backupDir, $onProgress, $tables);
            }

            File::delete($errorFile);
            $this->emitProgress($onProgress, 70, '系统数据表备份完成');

            return true;
        } catch (\Throwable $e) {
            Log::error('数据库备份异常', ['error' => $e->getMessage()]);
            return $this->backupDatabaseWithLaravel($backupDir, $onProgress, $tables);
        }
    }

    /**
     * 执行 mysqldump 并按其输出文件增长速度上报进度
     *
     * @param array $tables 本次备份的表清单，用于估算输出总量
     *
     * @return int mysqldump 退出码
     */
    protected function runDumpWithProgress(string $command, string $sqlFile, ?callable $onProgress = null, array $tables = []): int
    {
        $process = @proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        if (!is_resource($process)) {
            \exec($command, $output, $returnCode);
            return (int) $returnCode;
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        // 用 information_schema 的库大小估算总输出量，换算 25%-70% 区间内的进度
        // （只统计本次备份的系统表，应用表不计入，避免进度永远停在很低百分比）
        $estimated = $this->estimateTableSize($tables);
        $lastPercent = -1;
        $lastReportAt = 0;
        $exitCode = null;

        while (true) {
            $status = proc_get_status($process);
            clearstatcache(true, $sqlFile);
            // mysqldump 正在写入该文件，用 @filesize 避免 Windows 下读取失败触发警告
            $written = is_file($sqlFile) ? (int) @filesize($sqlFile) : 0;

            if ($estimated > 0) {
                $ratio = min(0.97, $written / $estimated);
                $percent = 25 + (int) floor($ratio * 45);
                if ($percent !== $lastPercent) {
                    $lastPercent = $percent;
                    $this->emitProgress(
                        $onProgress,
                        $percent,
                        '正在备份数据库，已写入 ' . $this->formatBytes($written) . '...'
                    );
                }
            } elseif (time() - $lastReportAt >= 3) {
                // 无法估算总量时至少每 3 秒刷新一次已写入大小
                $lastReportAt = time();
                $this->emitProgress(
                    $onProgress,
                    25,
                    '正在备份数据库，已写入 ' . $this->formatBytes($written) . '...'
                );
            }

            if (!$status['running']) {
                $exitCode = (int) $status['exitcode'];
                break;
            }

            usleep(300000);
        }

        $closeCode = proc_close($process);

        return $exitCode !== null && $exitCode >= 0 ? $exitCode : (int) $closeCode;
    }

    /**
     * 估算指定表的合计大小（字节），用于换算数据库备份进度
     *
     * @param array $tables 待估算的表清单
     */
    protected function estimateTableSize(array $tables): int
    {
        if (empty($tables) || DB::connection()->getDriverName() !== 'mysql') {
            return 0;
        }

        try {
            $database = config('database.connections.mysql.database');
            $row = DB::selectOne(
                'SELECT SUM(DATA_LENGTH + INDEX_LENGTH) AS total_size FROM information_schema.TABLES'
                . ' WHERE TABLE_SCHEMA = ? AND TABLE_NAME IN (' . $this->quoteList($tables) . ')',
                [$database]
            );

            return (int) ($row->total_size ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * 把表名拼成 SQL IN 列表（表名已按标识符字符校验，不存在注入风险）
     */
    protected function quoteList(array $tables): string
    {
        $quoted = [];
        foreach ($tables as $table) {
            $table = (string) $table;
            if (preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                $quoted[] = "'" . $table . "'";
            }
        }

        return empty($quoted) ? "''" : implode(',', $quoted);
    }

    /**
     * 以人类可读格式输出字节数
     */
    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }

    /**
     * 上报备份内部进度（0-100）
     */
    protected function emitProgress(?callable $onProgress, int $percent, string $message): void
    {
        if ($onProgress !== null) {
            $onProgress(max(0, min(100, $percent)), $message);
        }
    }

    /**
     * Laravel 方式导出指定表（每批 500 行流式读取，避免大表撑爆内存）
     *
     * @param array $tables 待备份的表清单（系统表）
     */
    protected function backupDatabaseWithLaravel(string $backupDir, ?callable $onProgress = null, array $tables = []): bool
    {
        try {
            $sqlFile = $backupDir . '/db_backup.sql';
            $fp = fopen($sqlFile, 'w');
            if ($fp === false) {
                Log::error('无法打开SQL备份文件进行写入', ['path' => $sqlFile]);
                return false;
            }

            // 写入文件头
            fwrite($fp, "-- Database Backup\n");
            fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
            fwrite($fp, "-- Scope: system tables only\n");
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $driver = DB::connection()->getDriverName();
            $existing = $this->listAllTables();
            $totalTables = count($tables);
            $tableIndex = 0;

            foreach ($tables as $tableName) {
                // 备份过程中可能已被删表，跳过不存在的表
                if (! in_array($tableName, $existing, true)) {
                    continue;
                }
                $tableIndex++;

                // 写入表结构
                $createSql = $this->buildCreateTableSql($driver, $tableName);
                if ($createSql !== null) {
                    fwrite($fp, "DROP TABLE IF EXISTS `{$tableName}`;\n");
                    fwrite($fp, $createSql . ";\n\n");
                }

                // 流式分批读取数据，每批 500 行
                $total = DB::table($tableName)->count();
                if ($total === 0) {
                    $this->emitProgress($onProgress, 25 + (int) floor($tableIndex * 45 / max($totalTables, 1)), "正在备份系统数据表（{$tableIndex}/{$totalTables} 张表）...");
                    continue;
                }

                $batchSize = 500;
                $batches = (int) ceil($total / $batchSize);

                for ($i = 0; $i < $batches; $i++) {
                    $rows = DB::table($tableName)
                        ->offset($i * $batchSize)
                        ->limit($batchSize)
                        ->get();

                    foreach ($rows as $row) {
                        $values = array_map(function ($val) {
                            return is_null($val) ? 'NULL' : "'" . addslashes($val) . "'";
                        }, (array) $row);
                        fwrite($fp, "INSERT INTO `{$tableName}` VALUES (" . implode(', ', $values) . ");\n");
                    }

                    // 释放当前批次内存
                    unset($rows);

                    $tableRatio = ($tableIndex - 1 + ($i + 1) / $batches) / max($totalTables, 1);
                    $this->emitProgress($onProgress, 25 + (int) floor($tableRatio * 45), "正在备份系统数据表（表 {$tableIndex}/{$totalTables}，批次 " . ($i + 1) . "/{$batches}）...");
                }

                fwrite($fp, "\n");
            }

            fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($fp);

            $this->emitProgress($onProgress, 70, '系统数据表备份完成');

            return true;
        } catch (\Throwable $e) {
            Log::error('Laravel方式数据库备份失败', ['error' => $e->getMessage()]);
            if (isset($fp) && is_resource($fp)) {
                fclose($fp);
            }
            return false;
        }
    }

    /**
     * 列出当前连接数据库中的全部数据表
     *
     * 不用 SHOW TABLES 的列名（Tables_in_{db}）解析，也不依赖框架较新版本的
     * Schema::getTables()，避免在旧版本框架上执行升级时类/方法不存在。
     *
     * @return string[]
     */
    protected function listAllTables(): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");

            return array_map(fn ($row) => (string) $row->name, $rows);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            $database = config('database.connections.mysql.database');
            $rows = DB::select(
                "SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'",
                [$database]
            );

            return array_map(fn ($row) => (string) $row->name, $rows);
        }

        // 其他驱动退化为按连接读取表清单，失败时返回空数组，由调用方跳过数据库备份
        try {
            return array_values(array_map('strval', DB::connection()->getSchemaBuilder()->getTableListing()));
        } catch (\Throwable $e) {
            Log::warning('无法获取数据表清单', ['driver' => $driver, 'error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * 生成指定表的建表语句
     *
     * @return string|null 无法获取时返回 null（跳过该表结构，只导出数据）
     */
    protected function buildCreateTableSql(string $driver, string $tableName): ?string
    {
        try {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $row = (array) DB::selectOne("SHOW CREATE TABLE `{$tableName}`");

                return $row['Create Table'] ?? null;
            }

            if ($driver === 'sqlite') {
                $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tableName]);

                return $row->sql ?? null;
            }
        } catch (\Throwable $e) {
            Log::warning('获取建表语句失败', ['table' => $tableName, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * 获取系统表清单（升级备份与回滚的范围）
     *
     * 系统表 = 库内全部数据表，排除应用数据表（统一使用 app_{app_id}_ 前缀）。
     * 系统升级包携带的迁移只改动系统表，应用表属业务数据：纳入备份会让备份
     * 体积随业务数据增长，回滚时还会把升级期间新产生的业务数据一并覆盖掉。
     *
     * 按前缀整体排除而非按 apps 表登记的应用清单反推：已卸载/手工建表残留的
     * 应用表（如 app_niuren_miniapp_*）不在 apps 表里，按清单反推会漏掉它们。
     *
     * @return string[]
     */
    protected function getSystemTables(): array
    {
        return array_values(array_filter($this->listAllTables(), function (string $table) {
            // 框架自身的 app_ 前缀系统表（应用备份记录、应用依赖、应用操作日志）保留在备份范围内
            if (in_array($table, self::SYSTEM_APP_PREFIXED_TABLES, true)) {
                return true;
            }

            return ! str_starts_with($table, self::APP_TABLE_PREFIX);
        }));
    }

    protected function packageBackup(string $backupDir, string $version, string $timestamp, ?callable $onProgress = null): ?string
    {
        $zipPath = $this->backupBasePath . "/backup_{$version}_{$timestamp}.zip";

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            Log::error('无法创建备份压缩包', ['path' => $zipPath]);
            return null;
        }

        $files = iterator_to_array(new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($backupDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        ), false);

        $total = count($files);
        $lastPercent = -1;
        $this->emitProgress($onProgress, 70, "正在压缩备份包（共 {$total} 个文件）...");

        foreach ($files as $index => $file) {
            if (!$file->isFile()) {
                continue;
            }
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen(realpath($backupDir)) + 1);
            // 标准化路径分隔符：Windows 下 getRealPath 返回反斜杠，ZIP 规范要求正斜杠
            $relativePath = str_replace('\\', '/', $relativePath);
            $zip->addFile($filePath, $relativePath);

            $percent = 70 + (int) floor(($index + 1) * 28 / max($total, 1));
            if ($percent !== $lastPercent) {
                $lastPercent = $percent;
                $this->emitProgress($onProgress, $percent, '正在压缩备份包（' . ($index + 1) . "/{$total}）...");
            }
        }

        // addFile 仅登记文件，close 时才真正写入压缩数据，此处给出明确提示
        $this->emitProgress($onProgress, 98, '正在写入备份压缩包...');
        $zip->close();

        return $zipPath;
    }

    public function restoreFromBackup(string $backupZipPath, array $upgradeJson): bool
    {
        if (!File::exists($backupZipPath)) {
            Log::error('备份文件不存在', ['path' => $backupZipPath]);
            return false;
        }

        $tempDir = storage_path('app_versionmgr/temp/restore_' . time());
        File::makeDirectory($tempDir, 0755, true);

        try {
            $zip = new ZipArchive;
            if ($zip->open($backupZipPath) !== true) {
                return false;
            }
            $zip->extractTo($tempDir);
            $zip->close();

            // 缺陷二修复：手动回滚等场景外部可能传入空 upgradeJson（restoreFromBackup($backupPath, [])），
            // 导致 restoreCodeFiles 因 files 列表为空而两个 foreach 均不执行、代码根本不被恢复（假回滚）。
            // 备份包内的 backup_manifest.json 在 createBackup 时已固化完整 files 结构，
            // 故当外部未提供 files 时，从包内 manifest 读取补全，确保代码可被真正恢复。
            if (empty($upgradeJson['files'])) {
                $manifest = $this->readManifest($tempDir);
                if ($manifest !== null) {
                    $upgradeJson = $manifest;
                }
            }

            $this->restoreCodeFiles($tempDir . '/code', $upgradeJson);

            return true;
        } catch (\Throwable $e) {
            Log::error('恢复备份失败', ['error' => $e->getMessage()]);
            return false;
        } finally {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }

    protected function restoreCodeFiles(string $codeBackupDir, array $upgradeJson): void
    {
        if (!File::isDirectory($codeBackupDir)) {
            return;
        }

        $files = $upgradeJson['files'] ?? [];
        $modifyFiles = $files['modify'] ?? [];
        $deleteFiles = $files['delete'] ?? [];
        $addFiles = $files['add'] ?? [];

        $restoreFiles = array_merge($modifyFiles, $deleteFiles);
        foreach ($restoreFiles as $relativePath) {
            $backupFile = $codeBackupDir . '/' . $relativePath;
            $targetFile = $this->codeBasePath . '/' . $relativePath;

            if (File::exists($backupFile)) {
                $destDir = dirname($targetFile);
                if (!File::isDirectory($destDir)) {
                    File::makeDirectory($destDir, 0755, true);
                }
                File::copy($backupFile, $targetFile);
            }
        }

        foreach ($addFiles as $relativePath) {
            $targetFile = $this->codeBasePath . '/' . $relativePath;
            if (File::exists($targetFile)) {
                File::delete($targetFile);
            }
        }
    }

    /**
     * 读取备份包内的 backup_manifest.json（含完整 files 结构与备份元信息）
     *
     * createBackup 打包时已将 files（modify/delete/add）等写入 manifest，
     * 恢复时若外部未传 files，可从此文件回读，作为代码恢复清单的可信来源。
     *
     * @param string $extractDir 备份包解压后的临时目录
     * @return array|null 解析成功返回 manifest 数组；文件不存在或解析失败返回 null
     */
    protected function readManifest(string $extractDir): ?array
    {
        $manifestFile = $extractDir . '/backup_manifest.json';
        if (!File::exists($manifestFile)) {
            return null;
        }

        $manifest = json_decode(File::get($manifestFile), true);

        return is_array($manifest) ? $manifest : null;
    }

    /**
     * 从备份包恢复数据库（仅限系统表）
     *
     * 只恢复 manifest 中声明为「系统表备份」的包：SQL 内仅含系统表，导入即可完成
     * 系统数据的定向回滚，应用表（app_{app_id}_ 前缀）的数据保持升级时原样。
     * 旧版本（本次改动之前）创建的全量库备份没有范围标记，直接导入会连带覆盖
     * 应用业务数据，因此跳过并记录日志，不做全库回滚。
     */
    public function restoreDatabase(string $backupZipPath): bool
    {
        $tempDir = storage_path('app_versionmgr/temp/db_restore_' . time());
        File::makeDirectory($tempDir, 0755, true);

        try {
            $zip = new ZipArchive;
            if ($zip->open($backupZipPath) !== true) {
                return false;
            }
            $zip->extractTo($tempDir);
            $zip->close();

            $sqlFile = $tempDir . '/db_backup.sql';
            if (!File::exists($sqlFile)) {
                return false;
            }

            // 范围校验：只有声明了系统表备份范围的包才允许恢复
            $manifest = $this->readManifest($tempDir);
            $scope = $manifest['db_scope'] ?? '';
            $tables = (array) ($manifest['db_tables'] ?? []);
            if ($scope !== 'system' || empty($tables)) {
                Log::warning('备份包未声明系统表备份范围，跳过数据库恢复以避免覆盖应用数据', [
                    'backup' => $backupZipPath,
                    'db_scope' => $scope,
                ]);

                return false;
            }

            // 非 MySQL 驱动（如测试用的 sqlite）直接用 PDO 执行，不经过 mysql 客户端
            if (DB::connection()->getDriverName() !== 'mysql') {
                DB::unprepared(File::get($sqlFile));

                return true;
            }

            $database = config('database.connections.mysql.database');
            $username = config('database.connections.mysql.username');
            $password = config('database.connections.mysql.password');
            $host = config('database.connections.mysql.host', '127.0.0.1');
            $port = config('database.connections.mysql.port', 3306);

            $auth = sprintf(
                '-h%s -P%s -u%s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username)
            );
            if ($password) {
                $auth .= ' -p' . escapeshellarg($password);
            }

            $command = sprintf('mysql %s %s < "%s" 2>&1', $auth, escapeshellarg($database), $sqlFile);

            if (!function_exists('exec')) {
                Log::warning('exec 函数不可用，使用 Laravel 方式恢复数据库');
                DB::unprepared(File::get($sqlFile));

                return true;
            }

            \exec($command, $output, $returnCode);

            if ($returnCode !== 0) {
                Log::warning('mysql命令恢复失败，尝试Laravel方式', ['return_code' => $returnCode]);
                DB::unprepared(File::get($sqlFile));
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('数据库恢复失败', ['error' => $e->getMessage()]);
            return false;
        } finally {
            if (File::isDirectory($tempDir)) {
                File::deleteDirectory($tempDir);
            }
        }
    }

    protected function cleanupOldBackups(): void
    {
        $backups = File::glob($this->backupBasePath . '/backup_*.zip');
        if (count($backups) <= 5) {
            return;
        }

        usort($backups, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });

        $toDelete = array_slice($backups, 5);
        foreach ($toDelete as $file) {
            File::delete($file);
        }
    }
}
