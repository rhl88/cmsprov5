<?php

declare(strict_types=1);

namespace App\Helpers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DatabaseBackupHelper
{
    /**
     * 从文件句柄中流式读取并提取 SQL 语句
     * 支持引号跟踪、转义字符，不一次加载整个文件到内存
     *
     * @param resource $fh 文件句柄
     * @return \Generator 逐条产生 SQL 语句
     */
    public static function streamParseSql($fh): \Generator
    {
        $buffer = '';
        $inSingleQuote = false;
        $inDoubleQuote = false;
        $prevChar = '';

        while (!feof($fh)) {
            $chunk = fread($fh, 1048576); // 每次读 1MB
            if ($chunk === false || $chunk === '') {
                break;
            }

            for ($i = 0; $i < strlen($chunk); $i++) {
                $char = $chunk[$i];

                // 处理转义字符
                if ($prevChar === '\\' && ($char === "'" || $char === '"' || $char === '\\')) {
                    $buffer .= $char;
                    $prevChar = '';
                    continue;
                }

                // 引号状态跟踪
                if ($char === "'" && !$inDoubleQuote) {
                    $inSingleQuote = !$inSingleQuote;
                } elseif ($char === '"' && !$inSingleQuote) {
                    $inDoubleQuote = !$inDoubleQuote;
                }

                // 引号外遇到分号 → 一条完整语句
                if ($char === ';' && !$inSingleQuote && !$inDoubleQuote) {
                    $buffer .= $char;
                    $statement = trim($buffer);
                    if (!empty($statement)) {
                        yield $statement;
                    }
                    $buffer = '';
                    $prevChar = '';
                    continue;
                }

                $buffer .= $char;
                $prevChar = $char;
            }
        }

        // 最后一段（文件末尾可能无分号）
        $statement = trim($buffer);
        if (!empty($statement)) {
            yield $statement;
        }
    }

    /**
     * 检查当前文件大小是否达到分卷阈值，是则自动切换文件
     *
     * @param resource &$fh 当前文件句柄（引用，可能被替换）
     * @param int &$partCounter 分卷计数器（引用）
     * @param string $dirPath 目录路径
     * @param int $volumeSizeMB 分卷大小（MB）
     * @return bool 是否切换了文件
     */
    public static function checkSplit(&$fh, int &$partCounter, string $dirPath, int $volumeSizeMB): bool
    {
        $threshold = $volumeSizeMB * 1048576;

        if (fstat($fh)['size'] >= $threshold) {
            fclose($fh);

            $partCounter++;
            $partFilename = 'db_backup.part' . $partCounter . '.sql';
            $partPath = $dirPath . '/' . $partFilename;

            $fh = fopen($partPath, 'w');
            if ($fh === false) {
                throw new \RuntimeException("无法创建分卷文件: {$partPath}");
            }

            return true;
        }

        return false;
    }

    /**
     * 将行数据构建为 INSERT 语句
     *
     * @param string $table 表名
     * @param array $columns 列名列表
     * @param array $row 行数据
     * @return string
     */
    public static function buildInsertSql(string $table, array $columns, array $row): string
    {
        $columnList = '`' . implode('`, `', $columns) . '`';
        $values = array_map(function ($val) {
            if (is_null($val)) {
                return 'NULL';
            }
            return "'" . addslashes((string) $val) . "'";
        }, $row);

        return "INSERT INTO `{$table}` ({$columnList}) VALUES (" . implode(', ', $values) . ");\n";
    }

    /**
     * 将行数据（stdClass）转为数组
     *
     * @param mixed $row 行数据
     * @return array
     */
    public static function rowToArray($row): array
    {
        return array_map(function ($val) {
            return is_null($val) ? null : (is_string($val) ? $val : $val);
        }, (array) $row);
    }

    /**
     * 以流式方式将表数据写入 SQL 文件，支持分卷
     *
     * @param string $table 表名
     * @param string $dirPath 写入目录
     * @param int $volumeSizeMB 分卷大小（MB）
     * @return array 写入的文件列表 [db_backup.sql, db_backup.part2.sql, ...]
     */
    public static function streamTableData(string $table, string $dirPath, int $volumeSizeMB = 2): array
    {
        $basePath = $dirPath . '/db_backup.sql';
        $baseFh = fopen($basePath, 'w');

        // 写入 DROP 和 CREATE 语句
        $createTable = DB::selectOne("SHOW CREATE TABLE `{$table}`");
        $createKey = 'Create Table';
        fwrite($baseFh, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($baseFh, $createTable->$createKey . ";\n\n");

        // 数据部分写入（可能分卷）
        $dataFiles = [$basePath];
        $partCounter = 1;

        // 先查询总行数判断是否无数据
        $total = DB::table($table)->count();
        if ($total > 0) {
            fwrite($baseFh, "-- Data for table `{$table}`\n");
        } else {
            fclose($baseFh);
            return $dataFiles;
        }

        // 使用局部变量跟踪当前文件句柄，通过引用传递给闭包
        // 避免闭包内重新赋值 $baseFh 导致分卷后句柄丢失
        $fh = $baseFh;
        $columns = null;

        DB::table($table)->orderBy('id')->chunk(1000, function ($rows) use ($table, $dirPath, $volumeSizeMB, $baseFh, &$fh, &$partCounter, &$dataFiles, &$columns) {
            foreach ($rows as $row) {
                $rowArr = self::rowToArray($row);

                if ($columns === null) {
                    $columns = array_keys($rowArr);
                }

                $sql = self::buildInsertSql($table, $columns, $rowArr);
                fwrite($fh, $sql);

                // 写入后检查分卷
                if (self::checkSplit($fh, $partCounter, $dirPath, $volumeSizeMB)) {
                    // 文件已切换，新文件存入列表
                    if ($fh !== $baseFh) {
                        $dataFiles[] = $dirPath . '/db_backup.part' . $partCounter . '.sql';
                    }
                }
            }
        });

        // 如果未发生分卷，$baseFh 仍然打开，需要关闭
        // 如果已发生分卷，$baseFh 已在第一次分卷时被 checkSplit 关闭（is_resource 返回 false）
        if (is_resource($baseFh)) {
            fclose($baseFh);
        }

        // 如果已发生分卷，最后一个分卷文件句柄需要额外关闭
        if ($fh !== $baseFh && is_resource($fh)) {
            fclose($fh);
        }

        // 返回去重后的文件列表
        return array_values(array_unique($dataFiles));
    }

    /**
     * 流式恢复 SQL 文件（支持分卷）
     *
     * @param array $sqlFiles 文件路径列表（按顺序）
     * @param array $expectedTables 期望恢复的表列表（用于 DROP）
     */
    public static function streamRestore(array $sqlFiles, array $expectedTables = []): void
    {
        // 先 DROP 旧表
        if (!empty($expectedTables)) {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($expectedTables as $tableName) {
                if (DB::getSchemaBuilder()->hasTable($tableName)) {
                    DB::statement("DROP TABLE IF EXISTS `{$tableName}`");
                }
            }
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        // 逐个文件流式恢复
        foreach ($sqlFiles as $filePath) {
            if (!file_exists($filePath)) {
                throw new \RuntimeException("分卷文件缺失: {$filePath}");
            }

            $fh = fopen($filePath, 'r');
            if ($fh === false) {
                throw new \RuntimeException("无法读取文件: {$filePath}");
            }

            try {
                foreach (self::streamParseSql($fh) as $statement) {
                    try {
                        DB::unprepared($statement);
                    } catch (\Throwable $e) {
                        Log::warning('SQL 执行失败（已跳过）', [
                            'error' => $e->getMessage(),
                            'sql' => mb_substr($statement, 0, 100),
                        ]);
                    }
                }
            } finally {
                fclose($fh);
            }
        }
    }

    /**
     * 生成分卷清单
     *
     * @param string $dirPath 目录路径
     * @param int $volumeSizeMB 分卷大小（MB）
     * @param array $tables 表名列表
     * @param array $sqlFiles SQL 文件路径列表
     */
    public static function writeVolumeManifest(string $dirPath, int $volumeSizeMB, array $tables, array $sqlFiles): void
    {
        $manifest = [
            'volume_size_mb' => $volumeSizeMB,
            'total_volumes' => count($sqlFiles),
            'tables' => $tables,
            'sql_files' => array_map('basename', $sqlFiles),
            'created_at' => date('Y-m-d H:i:s'),
        ];

        file_put_contents(
            $dirPath . '/volume_manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * 获取分卷文件列表
     *
     * @param string $dirPath 解压后的临时目录
     * @return array
     */
    public static function resolveSqlFiles(string $dirPath): array
    {
        $manifest = self::getVolumeInfo($dirPath);
        if ($manifest && isset($manifest['sql_files'])) {
            $files = [];
            foreach ($manifest['sql_files'] as $basename) {
                $files[] = $dirPath . '/' . $basename;
            }
            return $files;
        }

        // 旧版单文件兼容
        $legacyFile = $dirPath . '/db_backup.sql';
        if (file_exists($legacyFile)) {
            return [$legacyFile];
        }

        throw new \RuntimeException('未找到备份 SQL 文件');
    }

    /**
     * 获取分卷清单信息
     *
     * @param string $dirPath 解压后的临时目录
     * @return array|null
     */
    public static function getVolumeInfo(string $dirPath): ?array
    {
        $manifestPath = $dirPath . '/volume_manifest.json';
        if (!file_exists($manifestPath)) {
            return null;
        }
        return json_decode(file_get_contents($manifestPath), true);
    }
}
