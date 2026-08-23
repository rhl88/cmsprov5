<?php

namespace App\Console\Commands;

use App\Services\KeyMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class KeyMigrateImportCommand extends Command
{
    protected $signature = 'key-migrate:import
                            {--file= : 导出文件路径（必填）}
                            {--tables= : 逗号分隔的表名/通配符过滤，只导入匹配的表，如 "app_cmspro_clineproxy_%"}
                            {--truncate : 导入前清空目标表（危险，默认仅当确认时使用）}
                            {--passphrase= : 导出文件加密口令（导出时若使用过则必须提供）}
                            {--force : 跳过确认，直接导入}';

    protected $description = '导入跨站点迁移数据，将明文数据用目标站点 APP_KEY 重新加密后写入数据库';

    public function handle(KeyMigrationService $service): int
    {
        $file = $this->option('file');
        if (!$file || !is_file($file)) {
            $this->error('导出文件不存在：' . ($file ?: '(未指定)'));
            return self::FAILURE;
        }

        $json = file_get_contents($file);
        if ($json === false) {
            $this->error('读取导出文件失败');
            return self::FAILURE;
        }

        // 解密导出文件
        $passphrase = $this->option('passphrase');
        if (str_starts_with($json, 'ENCRYPTED:')) {
            if ($passphrase === null || $passphrase === '') {
                $this->error('导出文件已加密，必须提供 --passphrase 口令');
                return self::FAILURE;
            }
            $decrypted = openssl_decrypt(
                substr($json, strlen('ENCRYPTED:')),
                'AES-256-CBC',
                hash('sha256', $passphrase),
                0,
                substr(hash('sha256', $passphrase), 0, 16)
            );
            if ($decrypted === false) {
                $this->error('导出文件解密失败，口令可能不正确');
                return self::FAILURE;
            }
            $json = $decrypted;
        } elseif ($passphrase !== null && $passphrase !== '') {
            $this->warn('导出文件未加密，--passphrase 参数将被忽略');
        }

        $result = json_decode($json, true);
        if (!is_array($result) || !isset($result['tables'])) {
            $this->error('导出文件格式不正确');
            return self::FAILURE;
        }

        $sourceKey = $result['meta']['app_key'] ?? '未知';
        $targetKey = config('app.key');
        $this->info(sprintf('源站点 APP_KEY：%s', $sourceKey));
        $this->info(sprintf('目标站点 APP_KEY：%s', $targetKey));

        // 源目标 key 相同时给出提示
        if ($sourceKey === $targetKey) {
            $this->warn('源站点与目标站点 APP_KEY 相同，无需重加密，可直接 SQL 迁移数据');
        }

        $tables = array_keys($result['tables']);
        $tableFilter = $this->option('tables');
        if ($tableFilter !== null && $tableFilter !== '') {
            $patterns = array_map('trim', explode(',', $tableFilter));
            $patterns = array_filter($patterns);
            $tables = array_values(array_filter($tables, function (string $table) use ($patterns) {
                foreach ($patterns as $pattern) {
                    if (fnmatch($pattern, $table)) {
                        return true;
                    }
                }
                return false;
            }));
        }

        if (empty($tables)) {
            $this->error('没有匹配到需要导入的表');
            return self::FAILURE;
        }

        $totalRows = 0;
        foreach ($tables as $table) {
            $totalRows += count($result['tables'][$table]['rows'] ?? []);
        }

        $this->info(sprintf('将导入 %d 张表，共 %d 行数据', count($tables), $totalRows));

        // 确认环节
        $truncate = (bool) $this->option('truncate');
        if ($truncate) {
            $this->warn('--truncate 将在导入前清空目标表数据，该操作不可恢复！');
        }
        if (!$this->option('force')) {
            if (!$this->confirm('确认开始导入？', false)) {
                $this->info('已取消导入');
                return self::SUCCESS;
            }
        }

        $allWarnings = [];
        $insertedTotal = 0;

        // truncate 是 DDL 语句，隐式提交事务，必须在事务外执行
        if ($truncate) {
            foreach ($tables as $table) {
                DB::table($table)->truncate();
            }
            $this->line('已清空目标表');
        }

        DB::transaction(function () use ($service, $result, $tables, &$allWarnings, &$insertedTotal) {
            foreach ($tables as $table) {
                $tableData = $result['tables'][$table];
                $imported = $service->importTable(
                    $table,
                    $tableData['rows'] ?? []
                );

                $allWarnings = array_merge($allWarnings, $imported['warnings']);
                $insertedTotal += $imported['inserted'];
                $this->line(sprintf('  表 %s：导入 %d 行', $table, $imported['inserted']));
            }
        });

        $this->newLine();
        $this->info(sprintf('导入完成，共 %d 行', $insertedTotal));

        if (!empty($result['warnings'])) {
            $this->newLine();
            $this->warn('导出时存在解密失败保留原密文的字段：');
            foreach (array_unique($result['warnings']) as $warning) {
                $this->warn('  - ' . $warning);
            }
        }

        if (!empty($allWarnings)) {
            $this->newLine();
            $this->warn('导入时处理异常：');
            foreach (array_unique($allWarnings) as $warning) {
                $this->warn('  - ' . $warning);
            }
        }

        return self::SUCCESS;
    }
}