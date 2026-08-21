<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 通用密钥迁移服务
 *
 * 用于跨站点数据迁移时，处理 Laravel Crypt 加密字段的密钥差异问题。
 *
 * 核心原理：Laravel Crypt::encryptString() 生成的密文是 base64 编码的 JSON
 * （{"iv":...,"value":...,"mac":...,"tag":...}），其 base64 前缀恒为 "eyJpdiI6"。
 * 因此无需维护字段名清单，仅凭值特征即可识别所有加密字段：
 *   - 导出端：用源站 APP_KEY 解密为明文
 *   - 导入端：用目标站 APP_KEY 重新加密
 *
 * 局限：仅识别 Laravel 标准 Crypt 格式；自写 openssl_encrypt 或其他库加密的字段
 * 特征不符，会原样保留（不误伤、不转换）。
 */
class KeyMigrationService
{
    /**
     * Laravel 加密串的 base64 前缀（{"iv": 的 base64 编码）
     */
    public const ENCRYPTED_PREFIX = 'eyJpdiI6';

    /**
     * 默认跳过的系统框架表
     */
    protected const SKIP_TABLES = [
        'migrations',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
        'personal_access_tokens',
    ];

    /**
     * 判断一个字符串是否为 Laravel Crypt 加密串
     */
    public function isEncryptedValue(mixed $value): bool
    {
        return is_string($value)
            && $value !== ''
            && str_starts_with($value, self::ENCRYPTED_PREFIX);
    }

    /**
     * 尝试解密，失败返回 null
     */
    public function tryDecrypt(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 获取需要处理的业务表列表
     *
     * @param string|null $tableFilter 逗号分隔的表名/通配符过滤，null 表示默认只处理 app_ 前缀业务表
     * @return array<int, string>
     */
    public function getTables(?string $tableFilter = null): array
    {
        $allTables = array_column(Schema::getConnection()->getSchemaBuilder()->getTables(), 'name');

        if ($tableFilter !== null && $tableFilter !== '') {
            $patterns = array_map('trim', explode(',', $tableFilter));
            $patterns = array_filter($patterns);

            return array_values(array_filter($allTables, function (string $table) use ($patterns) {
                foreach ($patterns as $pattern) {
                    if (fnmatch($pattern, $table)) {
                        return true;
                    }
                }
                return false;
            }));
        }

        // 默认只处理业务表（app_ 前缀），跳过框架表
        return array_values(array_filter($allTables, function (string $table) {
            if (in_array($table, self::SKIP_TABLES, true)) {
                return false;
            }
            return str_starts_with($table, 'app_');
        }));
    }

    /**
     * 获取表的字符串类型列名（仅这些列可能存储加密串）
     *
     * @return array<int, string>
     */
    public function getStringColumns(string $table): array
    {
        $columns = Schema::getColumnListing($table);
        $stringColumns = [];

        foreach ($columns as $column) {
            $type = Schema::getColumnType($table, $column);
            // 仅处理可能存储长文本的字符串类型
            if (in_array($type, ['string', 'text', 'mediumtext', 'longtext', 'json', 'char'], true)) {
                $stringColumns[] = $column;
            }
        }

        return $stringColumns;
    }

    /**
     * 导出：将指定表的数据解密为明文并返回
     *
     * 采用行级加密标记：每行附加 "_encrypted_cols" 记录该行哪些列是加密列，
     * 以支持同一列内混有加密行与明文行的情况。
     *
     * @param string $table 表名
     * @return array{rows: array<int, array<string, mixed>>, warnings: array<int, string>}
     */
    public function exportTable(string $table): array
    {
        $stringColumns = $this->getStringColumns($table);
        $warnings = [];
        $rows = [];

        // 分批读取，避免大表内存溢出
        DB::table($table)->orderBy('id')->chunkById(500, function ($chunk) use (&$rows, &$warnings, $stringColumns, $table) {
            foreach ($chunk as $row) {
                $data = (array) $row;
                $rowEncryptedCols = [];

                foreach ($stringColumns as $column) {
                    $value = $data[$column] ?? null;
                    if (!$this->isEncryptedValue($value)) {
                        continue;
                    }

                    $plain = $this->tryDecrypt($value);
                    if ($plain === null) {
                        $warnings[] = "表 {$table} 列 {$column} 解密失败，已保留原密文";
                        continue;
                    }

                    $data[$column] = $plain;
                    $rowEncryptedCols[] = $column;
                }

                // 行级加密标记：标记本行哪些列需要导入端重加密
                $data['_encrypted_cols'] = $rowEncryptedCols;
                $rows[] = $data;
            }
        });

        return [
            'rows' => $rows,
            'warnings' => $warnings,
        ];
    }

    /**
     * 导入：将明文数据用目标站 key 重新加密并写入
     *
     * 注意：调用方需在事务外执行 truncate（TRUNCATE 是 DDL，隐式提交事务）。
     *
     * @param string $table 表名
     * @param array<int, array<string, mixed>> $rows 明文数据行（含行级 _encrypted_cols 标记）
     * @return array{inserted: int, warnings: array<int, string>}
     */
    public function importTable(string $table, array $rows): array
    {
        $warnings = [];
        $inserted = 0;

        foreach ($rows as $row) {
            $data = $row;
            $rowEncryptedCols = $data['_encrypted_cols'] ?? [];
            unset($data['_encrypted_cols']);

            foreach ($rowEncryptedCols as $column) {
                $value = $data[$column] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }
                try {
                    $data[$column] = Crypt::encryptString((string) $value);
                } catch (\Throwable $e) {
                    $warnings[] = "表 {$table} 列 {$column} 加密失败：{$e->getMessage()}";
                }
            }
            DB::table($table)->insert($data);
            $inserted++;
        }

        return ['inserted' => $inserted, 'warnings' => $warnings];
    }
}