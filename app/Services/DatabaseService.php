<?php

namespace App\Services;

use App\Helpers\DatabaseBackupHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseService
{
    /** SQL执行器单次查询最大返回行数 */
    protected const SQL_MAX_ROWS = 1000;

    /** SQL执行器识别的查询类语句关键字 */
    protected const QUERY_KEYWORDS = 'select|show|desc|describe|explain|with';

    protected array $systemTablePrefixes = ['admin_', 'migrations', 'cache', 'jobs', 'personal_access_tokens', 'password_reset_tokens', 'failed_jobs'];

    protected array $fieldTypes = [
        'int', 'tinyint', 'smallint', 'mediumint', 'bigint',
        'varchar', 'char', 'text', 'mediumtext', 'longtext',
        'date', 'datetime', 'timestamp', 'time', 'year',
        'decimal', 'float', 'double',
        'json', 'enum', 'set', 'blob', 'binary',
    ];

    public function getTables(): array
    {
        $database = config('database.connections.mysql.database');
        $tables = DB::select("SHOW TABLE STATUS FROM `{$database}`");

        $result = [];
        foreach ($tables as $table) {
            $result[] = (array) $table;
        }

        return $result;
    }

    public function getTableInfo(string $table): ?array
    {
        $this->validateTableName($table);
        $database = config('database.connections.mysql.database');
        $tables = DB::select("SHOW TABLE STATUS FROM `{$database}` WHERE Name = ?", [$table]);

        if (empty($tables)) {
            return null;
        }

        return (array) $tables[0];
    }

    public function getTableColumns(string $table): array
    {
        $this->validateTableName($table);
        $columns = DB::select("SHOW FULL COLUMNS FROM `{$table}`");

        return array_map(fn ($col) => (array) $col, $columns);
    }

    public function createTable(string $table, string $comment): void
    {
        $this->validateTableName($table);

        if ($this->tableExists($table)) {
            throw new \Exception("数据表 {$table} 已存在");
        }

        $charset = config('database.connections.mysql.charset', 'utf8mb4');
        $collation = config('database.connections.mysql.collation', 'utf8mb4_unicode_ci');

        DB::statement("CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} AUTO_INCREMENT=1 COMMENT=?", [$comment]);
    }

    public function editTable(string $oldTable, string $newTable, string $comment): void
    {
        $this->validateTableName($oldTable);
        $this->validateTableName($newTable);
        $this->ensureNotSystemTable($oldTable, '编辑');

        $database = config('database.connections.mysql.database');

        if ($oldTable !== $newTable) {
            DB::statement("RENAME TABLE `{$database}`.`{$oldTable}` TO `{$database}`.`{$newTable}`");
        }

        DB::statement("ALTER TABLE `{$newTable}` COMMENT = ?", [$comment]);
    }

    public function copyTable(string $sourceTable, string $newTable): void
    {
        $this->validateTableName($sourceTable);
        $this->validateTableName($newTable);

        if (! $this->tableExists($sourceTable)) {
            throw new \Exception("源数据表 {$sourceTable} 不存在");
        }

        if ($this->tableExists($newTable)) {
            throw new \Exception("目标数据表 {$newTable} 已存在");
        }

        DB::statement("CREATE TABLE `{$newTable}` LIKE `{$sourceTable}`");
    }

    public function deleteTable(string $table): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '删除');

        DB::statement("DROP TABLE IF EXISTS `{$table}`");

        $backupDir = $this->getBackupPath($table);
        if (Storage::disk('local')->exists($backupDir)) {
            Storage::disk('local')->deleteDirectory($backupDir);
        }
    }

    public function optimizeTable(string $table): array
    {
        $this->validateTableName($table);
        $results = DB::select("OPTIMIZE TABLE `{$table}`");

        foreach ($results as $row) {
            if (strtolower($row->Msg_type) === 'status' && $row->Msg_text === 'OK') {
                return ['success' => true, 'message' => '优化完成'];
            }
        }

        foreach ($results as $row) {
            if (strtolower($row->Msg_type) === 'status' && str_contains($row->Msg_text, 'already up to date')) {
                return ['success' => false, 'message' => '表已是最新状态，无需优化'];
            }
        }

        $lastMsg = end($results);

        return ['success' => false, 'message' => '优化失败：'.($lastMsg ? $lastMsg->Msg_text : '未知错误')];
    }

    public function repairTable(string $table): array
    {
        $this->validateTableName($table);
        $results = DB::select("REPAIR TABLE `{$table}`");

        foreach ($results as $row) {
            if (strtolower($row->Msg_type) === 'status' && $row->Msg_text === 'OK') {
                return ['success' => true, 'message' => '修复完成'];
            }
        }

        $lastMsg = end($results);

        return ['success' => false, 'message' => '修复失败：'.($lastMsg ? $lastMsg->Msg_text : '未知错误')];
    }

    public function addFields(string $table, array $fields, string $afterField = ''): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '修改字段');

        $existingColumns = $this->getTableColumns($table);
        $existingNames = array_column($existingColumns, 'Field');

        $alterParts = [];
        $defaultValIndex = 0;

        foreach ($fields as $i => $field) {
            $name = $field['name'] ?? '';
            $type = $field['type'] ?? '';
            $length = $field['length'] ?? '';
            $default = $field['default'] ?? 'NONE';
            $defaultVal = $field['default_val'] ?? '';
            $remark = $field['remark'] ?? '';

            if (empty($name) || empty($type)) {
                throw new \Exception('第'.($i + 1).'行字段名和类型不能为空');
            }

            if (in_array($name, $existingNames)) {
                throw new \Exception("字段 {$name} 已存在");
            }

            $typeStr = $this->buildFieldType($type, $length);
            $defaultStr = $this->buildFieldDefault($default, $defaultVal);
            $position = $this->buildFieldPosition($afterField, $i, $fields, $name);

            $alterParts[] = "ADD `{$name}` {$typeStr} {$defaultStr} COMMENT '{$remark}' {$position}";
        }

        $sql = "ALTER TABLE `{$table}` ".implode(', ', $alterParts);
        DB::statement($sql);
    }

    public function editField(string $table, string $oldName, string $name, string $type, ?string $length, string $default, string $defaultVal, string $remark, string $afterField = ''): void
    {
        $this->validateTableName($table);
        $this->validateFieldName($oldName);
        $this->validateFieldName($name);
        $this->ensureNotSystemTable($table, '修改字段');

        $typeStr = $this->buildFieldType($type, $length);
        $defaultStr = $this->buildFieldDefault($default, $defaultVal);

        $sql = "ALTER TABLE `{$table}` CHANGE `{$oldName}` `{$name}` {$typeStr} {$defaultStr} COMMENT ?";

        if (! empty($afterField)) {
            $this->validateFieldName($afterField);
            $sql .= " AFTER `{$afterField}`";
        }

        DB::statement($sql, [$remark]);
    }

    public function deleteField(string $table, string $field): void
    {
        $this->validateTableName($table);
        $this->validateFieldName($field);
        $this->ensureNotSystemTable($table, '删除字段');

        if (strtolower($field) === 'id') {
            throw new \Exception('ID字段禁止删除');
        }

        DB::statement("ALTER TABLE `{$table}` DROP `{$field}`");
    }

    public function deleteFields(string $table, array $fields): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '删除字段');

        $drops = [];
        foreach ($fields as $field) {
            $this->validateFieldName($field);
            if (strtolower($field) === 'id') {
                throw new \Exception('ID字段禁止删除');
            }
            $drops[] = "DROP `{$field}`";
        }

        DB::statement("ALTER TABLE `{$table}` ".implode(', ', $drops));
    }

    public function addFieldIndex(string $table, string $field): void
    {
        $this->validateTableName($table);
        $this->validateFieldName($field);

        $indexes = DB::select("SHOW INDEX FROM `{$table}`");
        foreach ($indexes as $index) {
            if ($index->Column_name === $field) {
                throw new \Exception("字段 {$field} 已存在索引");
            }
        }

        DB::statement("ALTER TABLE `{$table}` ADD INDEX(`{$field}`)");
    }

    public function getTableData(string $table, int $page = 1, int $perPage = 20, ?string $searchField = null, ?string $searchValue = null): array
    {
        $this->validateTableName($table);

        $query = DB::table($table);

        if ($searchField && $searchValue) {
            $this->validateFieldName($searchField);
            $query->where($searchField, 'like', "%{$searchValue}%");
        }

        $total = $query->count();
        $items = $query->orderByDesc('id')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get()
            ->toArray();

        foreach ($items as &$item) {
            $item = (array) $item;
        }

        return [
            'items' => $items,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, ceil($total / $perPage)),
            ],
        ];
    }

    public function addTableRow(string $table, array $data): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '添加数据');
        DB::table($table)->insert($data);
    }

    public function editTableRow(string $table, int $id, array $data): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '编辑数据');
        DB::table($table)->where('id', $id)->update($data);
    }

    public function deleteTableRow(string $table, int $id): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '删除数据');
        DB::table($table)->where('id', $id)->delete();
    }

    public function deleteTableRows(string $table, array $ids): void
    {
        $this->validateTableName($table);
        $this->ensureNotSystemTable($table, '删除数据');
        DB::table($table)->whereIn('id', $ids)->delete();
    }

    public function backupTable(string $table, int $volumeSizeMB = 2): string
    {
        set_time_limit(0);
        $this->validateTableName($table);

        $backupDir = $this->getBackupPath($table);
        $filename = $table . '_' . date('YmdHis');
        $tableDir = storage_path('app/' . $backupDir . '/' . $filename);

        if (! is_dir($tableDir)) {
            mkdir($tableDir, 0755, true);
        }

        $files = $this->streamBackupTable($table, $tableDir, $volumeSizeMB);
        DatabaseBackupHelper::writeVolumeManifest($tableDir, $volumeSizeMB, [$table], $files);

        return $filename;
    }

    /**
     * 批量备份多张数据表
     *
     * 每张表独立生成备份目录（与单表备份结构一致），支持后续按表单独恢复；
     * 先统一校验全部表名，避免部分执行后因表名不合法而中断。
     *
     * @param  string[]  $tables  数据表名列表
     * @param  int  $volumeSizeMB  分卷大小（MB）
     * @return string[] 已备份的数据表名列表
     */
    public function backupTables(array $tables, int $volumeSizeMB = 2): array
    {
        set_time_limit(0);

        $tables = array_values(array_unique(array_filter($tables)));
        if (empty($tables)) {
            throw new \Exception('请选择要备份的数据表');
        }

        foreach ($tables as $table) {
            $this->validateTableName($table);
        }

        $total = count($tables);
        $this->setBackupProgress('running', '正在准备备份，共 '.$total.' 张表', 0, $total);

        foreach ($tables as $index => $table) {
            $this->setBackupProgress('running', '正在备份 '.$table.'（第 '.($index + 1).'/'.$total.' 张）', $index, $total, $table);
            $this->backupTable($table, $volumeSizeMB);
        }

        return $tables;
    }

    public function backupAll(int $volumeSizeMB = 2): string
    {
        set_time_limit(0);

        $tables = $this->getTables();
        $timestamp = date('YmdHis');
        $baseDir = storage_path('app/' . $this->getBackupPath('All') . '/full_' . $timestamp);
        $total = count($tables);

        if (! is_dir($baseDir)) {
            mkdir($baseDir, 0755, true);
        }

        $this->setBackupProgress('running', '正在准备全量备份，共 '.$total.' 张表', 0, $total);

        $allFiles = [];
        foreach ($tables as $index => $table) {
            $name = $table['Name'];
            $this->setBackupProgress('running', '正在备份 '.$name.'（第 '.($index + 1).'/'.$total.' 张）', $index, $total, $name);
            $files = $this->streamBackupTable($name, $baseDir, $volumeSizeMB);
            $allFiles = array_merge($allFiles, $files);
        }

        $allFiles = array_values(array_unique($allFiles));
        DatabaseBackupHelper::writeVolumeManifest($baseDir, $volumeSizeMB, array_column($tables, 'Name'), $allFiles);

        return $timestamp;
    }

    /**
     * 写入备份进度缓存（供前端轮询展示备份进度）
     *
     * 运行态由备份流程内部更新，成功/失败终态由控制器写入。
     * started_at 保留首次写入值，用于前端识别是否为本次发起的任务。
     *
     * @param  string  $status  状态：running 备份中 / success 成功 / error 失败
     * @param  string  $message  展示给用户的进度文案
     * @param  int  $done  已完成张数
     * @param  int  $total  总张数
     * @param  string|null  $current  当前正在备份的表名
     */
    public function setBackupProgress(string $status, string $message, int $done = 0, int $total = 0, ?string $current = null): void
    {
        $existing = \Illuminate\Support\Facades\Cache::get('db_backup_progress');

        \Illuminate\Support\Facades\Cache::put('db_backup_progress', [
            'status' => $status,
            'message' => $message,
            'done' => $done,
            'total' => $total,
            'current' => $current ?? '',
            'percent' => $total > 0 ? (int) floor($done / $total * 100) : ($status === 'success' ? 100 : 0),
            'started_at' => $existing['started_at'] ?? time(),
            'updated_at' => time(),
        ], 3600);
    }

    /**
     * 获取指定表（或 All 全量）的备份记录列表
     *
     * 每条备份对应一个备份目录，返回目录名、总大小与最后修改时间；
     * 全量备份额外兼容旧目录结构（database-backups/full_*）。
     *
     * @return array<int, array{name:string, size:int, time:int}>
     */
    public function getBackupList(string $table): array
    {
        $this->validateTableName($table);

        $result = [];
        $backupDir = storage_path('app/' . $this->getBackupPath($table));

        if (is_dir($backupDir)) {
            $result = $this->collectBackupEntries($backupDir);
        }

        // 全量页（All）额外合并：旧版全量备份目录 + 全部单表备份目录
        if ($table === 'All') {
            $rootDir = storage_path('app/database-backups');
            if (is_dir($rootDir)) {
                // 兼容旧版全量备份目录（直接位于 database-backups/full_*）
                $result = array_merge(
                    $result,
                    $this->collectBackupEntries($rootDir, 'full_')
                );

                // 合并所有单表备份（database-backups/{table}/{name}）
                foreach (array_diff(scandir($rootDir), ['.', '..', 'All']) as $name) {
                    $path = $rootDir . '/' . $name;
                    if (is_dir($path) && ! str_starts_with($name, 'full_') && ! str_starts_with($name, '.')) {
                        $result = array_merge($result, $this->collectBackupEntries($path));
                    }
                }
            }
        }

        usort($result, fn ($a, $b) => $b['time'] - $a['time']);

        return $result;
    }

    /**
     * 收集目录下的备份子目录信息
     *
     * @param  string  $dir  待扫描目录
     * @param  string|null  $prefix  仅收集以该前缀命名的子目录
     * @return array<int, array{name:string, size:int, time:int}>
     */
    protected function collectBackupEntries(string $dir, ?string $prefix = null): array
    {
        $entries = [];

        foreach (array_diff(scandir($dir), ['.', '..']) as $name) {
            $path = $dir . '/' . $name;
            if (! is_dir($path) || ($prefix !== null && ! str_starts_with($name, $prefix))) {
                continue;
            }

            // 跳过无 SQL 文件的空壳目录（如删除残留的空目录），避免列表出现 0 字节幽灵备份
            if (empty(glob($path . '/*.sql'))) {
                continue;
            }

            $entries[] = [
                'name' => $name,
                'size' => $this->getDirectorySize($path),
                'time' => (int) filemtime($path),
            ];
        }

        return $entries;
    }

    /**
     * 统计目录内全部文件的总大小（字节）
     */
    protected function getDirectorySize(string $dir): int
    {
        $size = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }

    public function recoverBackup(string $table, string $filename): array
    {
        set_time_limit(0);

        try {
            $tableDir = $this->locateBackupDir($table, $filename);

            // 从分卷清单读取备份包含的表，逐表 TRUNCATE 后按序恢复
            $manifest = DatabaseBackupHelper::getVolumeInfo($tableDir);
            $manifestTables = $manifest['tables'] ?? [];

            $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($tableDir);
            DatabaseBackupHelper::streamRestore($sqlFiles, $manifestTables);

            return ['code' => 0, 'message' => '恢复成功'];
        } catch (\Throwable $e) {
            Log::error('数据库恢复失败', ['table' => $table, 'error' => $e->getMessage()]);

            return ['code' => 50010, 'message' => '恢复失败：' . $e->getMessage()];
        }
    }

    public function deleteBackup(string $table, string $filename): void
    {
        $dir = $this->locateBackupDir($table, $filename);
        $this->removeDirectory($dir);
    }

    public function deleteBackups(string $table, array $filenames): void
    {
        foreach ($filenames as $filename) {
            $this->deleteBackup($table, $filename);
        }
    }

    /**
     * 从上传的备份文件恢复数据库
     *
     * 支持 .sql 单文件与 .zip 压缩包（zip 内可为分卷备份或含一层子目录）；
     * 上传内容自带建表语句，按清单逐表 TRUNCATE 后完整执行恢复。
     *
     * @param  string  $tmpPath  上传的临时文件路径
     * @param  string  $extension  文件扩展名（sql / zip）
     * @return array{code:int, message:string}
     */
    public function recoverFromUpload(string $tmpPath, string $extension): array
    {
        set_time_limit(0);

        $tempDir = null;

        try {
            if ($extension === 'zip') {
                $tempDir = sys_get_temp_dir() . '/cmspro_dbupload_' . uniqid();
                mkdir($tempDir, 0755, true);
                $this->extractBackupZip($tmpPath, $tempDir);
                $sqlFiles = $this->locateUploadedSqlFiles($tempDir);
            } else {
                $sqlFiles = [$tmpPath];
            }

            DatabaseBackupHelper::streamRestore($sqlFiles, []);

            return ['code' => 0, 'message' => '恢复成功'];
        } catch (\Throwable $e) {
            Log::error('上传备份恢复失败', ['error' => $e->getMessage()]);

            return ['code' => 50010, 'message' => '恢复失败：' . $e->getMessage()];
        } finally {
            if ($tempDir !== null && is_dir($tempDir)) {
                $this->removeDirectory($tempDir);
            }
        }
    }

    /**
     * 安全解压备份压缩包
     *
     * 仅提取合法命名的 SQL 与 JSON 清单文件，并按 basename 落盘，杜绝压缩包路径穿越。
     */
    protected function extractBackupZip(string $zipPath, string $targetDir): void
    {
        $zip = new \ZipArchive();

        if ($zip->open($zipPath) !== true) {
            throw new \Exception('无法读取压缩包，文件可能已损坏');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if ($entry === false || $entry === '') {
                    continue;
                }

                $basename = basename($entry);
                if (! preg_match('/^[A-Za-z0-9._\-]+$/', $basename) || $basename === '.' || $basename === '..') {
                    continue;
                }
                if (! preg_match('/\.(sql|json)$/i', $basename)) {
                    continue;
                }

                $source = $zip->getStream($entry);
                if ($source === false) {
                    continue;
                }

                $dest = fopen($targetDir . '/' . $basename, 'w');
                stream_copy_to_stream($source, $dest);
                fclose($source);
                fclose($dest);
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * 定位上传备份中的 SQL 文件列表
     *
     * 优先按分卷清单定位；其次兼容带一层子目录的压缩包；最后按文件名排序兜底收集。
     *
     * @return string[] SQL 文件绝对路径列表
     */
    protected function locateUploadedSqlFiles(string $dir): array
    {
        if (is_file($dir . '/db_backup.sql') || is_file($dir . '/volume_manifest.json')) {
            return DatabaseBackupHelper::resolveSqlFiles($dir);
        }

        // 兼容压缩包内含一层子目录的结构
        foreach (array_diff(scandir($dir), ['.', '..']) as $name) {
            $subDir = $dir . '/' . $name;
            if (is_dir($subDir)
                && (is_file($subDir . '/db_backup.sql') || is_file($subDir . '/volume_manifest.json'))) {
                return DatabaseBackupHelper::resolveSqlFiles($subDir);
            }
        }

        $sqlFiles = glob($dir . '/*.sql') ?: [];
        if (empty($sqlFiles)) {
            throw new \Exception('备份文件中未找到有效的 SQL 数据');
        }

        sort($sqlFiles);

        return $sqlFiles;
    }

    /**
     * 将指定备份目录打包为 ZIP 临时文件（供浏览器下载）
     *
     * 打包时跳过分卷进度缓存文件；文件平铺于 ZIP 根目录，
     * 与「上传恢复」能力闭环（重新上传即可恢复）。
     *
     * @param  string  $table  表名（All 表示全量）
     * @param  string  $filename  备份目录名
     * @return string ZIP 临时文件绝对路径（调用方负责发送后清理）
     */
    public function createBackupArchive(string $table, string $filename): string
    {
        $srcDir = $this->locateBackupDir($table, $filename);

        $zipPath = tempnam(sys_get_temp_dir(), 'cmspro_bk_') . '.zip';
        $zip = new \ZipArchive();

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \Exception('无法创建备份压缩包');
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($srcDir, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || str_starts_with($file->getBasename(), '.')) {
                continue;
            }

            $zip->addFile($file->getPathname(), $file->getBasename());
        }

        $zip->close();

        return $zipPath;
    }

    /**
     * 执行单条SQL语句
     *
     * 查询类语句（SELECT/SHOW/DESC/DESCRIBE/EXPLAIN/WITH）返回结果集（最多1000行），
     * 其余语句（INSERT/UPDATE/DELETE/DDL等）返回影响行数。
     *
     * @param  string  $sql  待执行的SQL语句（仅支持单条）
     * @return array{type:string, columns?:array, rows?:array, row_count?:int, truncated?:bool, affected?:int}
     *
     * @throws \InvalidArgumentException SQL为空或包含多条语句
     */
    public function executeSql(string $sql): array
    {
        $sql = trim($sql);
        if ($sql === '') {
            throw new \InvalidArgumentException('SQL语句不能为空');
        }

        $sql = rtrim($sql, ';');

        if (str_contains($this->stripLiterals($sql), ';')) {
            throw new \InvalidArgumentException('一次只能执行一条SQL语句');
        }

        if (preg_match('/^\s*('.self::QUERY_KEYWORDS.')\b/i', $sql, $matches)) {
            return $this->executeQuery($sql, strtoupper($matches[1]));
        }

        return ['type' => 'execute', 'affected' => DB::affectingStatement($sql)];
    }

    /**
     * 执行查询类语句并返回结果集
     *
     * SELECT 且未显式写 LIMIT 时包裹子查询限制返回量，防止大结果集占用过多内存；
     * 结果超过上限时截断并标记 truncated。
     *
     * @param  string  $sql  查询语句
     * @param  string  $keyword  语句首关键字（大写）
     * @return array{type:string, columns:array, rows:array, row_count:int, truncated:bool}
     */
    protected function executeQuery(string $sql, string $keyword): array
    {
        if ($keyword === 'SELECT' && ! preg_match('/\blimit\b/i', $this->stripLiterals($sql))) {
            $sql = 'SELECT * FROM ('.$sql.') AS cmspro_sql_wrapper LIMIT '.(self::SQL_MAX_ROWS + 1);
        }

        $rows = array_map(fn ($row) => (array) $row, DB::select($sql));

        $truncated = count($rows) > self::SQL_MAX_ROWS;
        if ($truncated) {
            $rows = array_slice($rows, 0, self::SQL_MAX_ROWS);
        }

        $columns = isset($rows[0]) ? array_keys($rows[0]) : [];

        return [
            'type' => 'query',
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => count($rows),
            'truncated' => $truncated,
        ];
    }

    /**
     * 去除SQL中的字符串字面量与反引号标识符
     *
     * 用于关键词判断，避免字面量或标识符中的关键词（如值为"limit"的字符串）干扰判断。
     */
    protected function stripLiterals(string $sql): string
    {
        $sql = (string) preg_replace("/'(?:[^'\\\\]|\\\\.)*'/s", "''", $sql);
        $sql = (string) preg_replace("/\"(?:[^\"\\\\]|\\\\.)*\"/s", '""', $sql);

        return (string) preg_replace('/`[^`]*`/', '', $sql);
    }

    public function isSystemTable(string $table): bool
    {
        foreach ($this->systemTablePrefixes as $prefix) {
            if (Str::startsWith($table, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function getFieldTypes(): array
    {
        return $this->fieldTypes;
    }

    protected function tableExists(string $table): bool
    {
        $database = config('database.connections.mysql.database');
        $result = DB::selectOne(
            'SELECT COUNT(*) as cnt FROM information_schema.tables WHERE table_schema = ? AND table_name = ?',
            [$database, $table]
        );

        return $result->cnt > 0;
    }

    protected function validateTableName(string $table): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table)) {
            throw new \Exception('数据表名格式不合法');
        }
    }

    protected function validateFieldName(string $field): void
    {
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $field)) {
            throw new \Exception('字段名格式不合法');
        }
    }

    /**
     * 定位备份目录的绝对路径
     *
     * 兼容旧版全量备份目录（database-backups/full_*，仅 table 为 All 时回退查找）。
     *
     * @param  string  $table  表名（All 表示全量）
     * @param  string  $filename  备份目录名
     */
    protected function locateBackupDir(string $table, string $filename): string
    {
        $this->validateTableName($table);

        if (! preg_match('/^[A-Za-z0-9_\-]+$/', $filename)) {
            throw new \Exception('备份名称格式不合法');
        }

        $dir = storage_path('app/' . $this->getBackupPath($table) . '/' . $filename);
        if (is_dir($dir)) {
            return $dir;
        }

        if ($table === 'All' && str_starts_with($filename, 'full_')) {
            $legacyDir = storage_path('app/database-backups/' . $filename);
            if (is_dir($legacyDir)) {
                return $legacyDir;
            }
        }

        // All 场景：在全部单表备份目录中查找（database-backups/{table}/{filename}）
        if ($table === 'All') {
            $rootDir = storage_path('app/database-backups');
            foreach (array_diff(@scandir($rootDir) ?: [], ['.', '..', 'All']) as $tableDir) {
                $candidate = $rootDir . '/' . $tableDir . '/' . $filename;
                if (is_dir($candidate)) {
                    return $candidate;
                }
            }
        }

        throw new \Exception('备份不存在或已被删除');
    }

    /**
     * 递归删除目录及其全部内容
     */
    protected function removeDirectory(string $dir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($dir);
    }

    protected function ensureNotSystemTable(string $table, string $operation): void
    {
        if ($this->isSystemTable($table)) {
            throw new \Exception("系统表禁止{$operation}");
        }
    }

    protected function getBackupPath(string $table): string
    {
        return "database-backups/{$table}";
    }

    protected function buildFieldType(string $type, ?string $length): string
    {
        $type = strtolower($type);

        if (in_array($type, ['int', 'tinyint', 'smallint', 'mediumint', 'bigint', 'varchar', 'char'])) {
            if (empty($length)) {
                throw new \Exception("类型 {$type} 必须指定长度");
            }

            return "{$type}({$length})";
        }

        if ($type === 'decimal' || $type === 'float' || $type === 'double') {
            if (! empty($length)) {
                return "{$type}({$length})";
            }
        }

        return $type;
    }

    protected function buildFieldDefault(string $default, string $defaultVal = ''): string
    {
        return match ($default) {
            'NONE' => 'NULL DEFAULT NULL',
            'NULL' => 'NULL DEFAULT NULL',
            'USER_DEFINED' => "NOT NULL DEFAULT '{$defaultVal}'",
            default => 'NULL DEFAULT NULL',
        };
    }

    protected function buildFieldPosition(string $afterField, int $index, array $fields, string $currentName): string
    {
        if (! empty($afterField)) {
            if ($index === 0) {
                $this->validateFieldName($afterField);

                return "AFTER `{$afterField}`";
            }
            $prevField = $fields[$index - 1]['name'] ?? '';
            if (! empty($prevField)) {
                return "AFTER `{$prevField}`";
            }
        }

        if ($index === 0) {
            return 'FIRST';
        }

        $prevField = $fields[$index - 1]['name'] ?? '';
        if (! empty($prevField)) {
            return "AFTER `{$prevField}`";
        }

        return '';
    }

    /**
     * 流式生成表备份文件（支持分卷）
     *
     * @param string $table 表名
     * @param string $dirPath 写入目录（绝对路径）
     * @param int $volumeSizeMB 分卷大小（MB）
     * @return string[] 生成的文件路径列表
     */
    protected function streamBackupTable(string $table, string $dirPath, int $volumeSizeMB = 2): array
    {
        $this->validateTableName($table);

        $files = DatabaseBackupHelper::streamTableData($table, $dirPath, $volumeSizeMB);

        // 在 db_backup.sql 头部追加注释头
        $headerFile = $dirPath . '/db_backup.sql';
        if (file_exists($headerFile)) {
            $header = "-- CmsPro Database Backup\n";
            $header .= '-- Date: ' . date('Y-m-d H:i:s') . "\n";
            $header .= "-- Table: {$table}\n\n";

            $existing = file_get_contents($headerFile);
            file_put_contents($headerFile, $header . $existing);
        }

        return $files;
    }
}
