<?php

namespace App\Apps\CmsproFlow\Services\NodeHandlers;

use Illuminate\Support\Facades\DB;

/**
 * 数据库操作节点处理器
 *
 * 在指定数据库连接上执行 SQL 语句。
 * 出于安全考虑，仅允许 SELECT 查询在线执行，写操作（INSERT/UPDATE/DELETE/DDL）需桌面端处理。
 * 内置禁用关键词检查，防止危险操作。
 */
class DatabaseHandler extends AbstractNodeHandler
{
    protected string $alias = 'database';
    protected string $name = '数据库操作';

    /**
     * 禁止在线执行的关键词（写操作与 DDL）
     */
    protected array $forbiddenKeywords = [
        'INSERT', 'UPDATE', 'DELETE', 'DROP', 'TRUNCATE', 'ALTER',
        'CREATE', 'GRANT', 'REVOKE', 'REPLACE', 'MERGE', 'CALL',
        'EXEC', 'EXECUTE', 'HANDLER', 'LOAD', 'OUTFILE', 'DUMPFILE',
    ];

    public function execute(array $formData, array $context): array
    {
        $connection = $this->getField($formData, 'connection', '默认');
        $sql = $this->getField($formData, 'sql', '');

        if (empty($sql)) {
            return $this->failure('SQL 语句不能为空');
        }

        if ($connection === '默认' || empty($connection)) {
            $connection = config('database.default');
        }

        // 安全校验：仅允许 SELECT
        $sqlUpper = strtoupper(trim($sql));
        foreach ($this->forbiddenKeywords as $keyword) {
            if (preg_match('/\b' . $keyword . '\b/', $sqlUpper)) {
                return $this->failure("在线执行禁止使用 {$keyword} 语句，请使用桌面客户端执行");
            }
        }

        if (!preg_match('/^SELECT\s+/i', trim($sql)) && !preg_match('/^\(\s*SELECT\s+/i', trim($sql))) {
            return $this->failure('在线执行仅支持 SELECT 查询');
        }

        try {
            $rows = DB::connection($connection)->select($sql);
            $count = count($rows);

            // 限制返回行数，避免内存溢出
            $limitedRows = array_slice($rows, 0, 1000);

            return $this->success("查询成功，返回 {$count} 行数据（最多展示 1000 行）", [
                'rows' => $limitedRows,
                'total' => $count,
                'truncated' => $count > 1000,
            ]);
        } catch (\Throwable $e) {
            $this->log('error', '数据库操作异常', ['sql' => $sql, 'error' => $e->getMessage()]);
            return $this->failure('数据库操作异常：' . $e->getMessage());
        }
    }
}
