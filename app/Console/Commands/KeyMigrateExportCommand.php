<?php

namespace App\Console\Commands;

use App\Services\KeyMigrationService;
use Illuminate\Console\Command;

class KeyMigrateExportCommand extends Command
{
    protected $signature = 'key-migrate:export
                            {--file= : 导出文件路径（默认 storage/app/key-migrate-export.json）}
                            {--tables= : 逗号分隔的表名/通配符过滤，如 "app_cmspro_clineproxy_%,app_cmspro_freebuffproxy_%"}
                            {--passphrase= : 导出文件加密口令（可选，用 AES-256-CBC 保护明文密钥）}';

    protected $description = '导出数据库数据，将 Laravel Crypt 加密字段解密为明文，用于跨站点迁移';

    public function handle(KeyMigrationService $service): int
    {
        $file = $this->option('file') ?: storage_path('app/key-migrate-export.json');
        $tables = $service->getTables($this->option('tables'));

        if (empty($tables)) {
            $this->error('没有找到需要导出的表');
            return self::FAILURE;
        }

        $this->info(sprintf('源站点 APP_KEY：%s', config('app.key')));
        $this->info(sprintf('共发现 %d 张表，开始导出...', count($tables)));

        $result = [
            'meta' => [
                'app_key' => config('app.key'),
                'cipher' => config('app.cipher'),
                'exported_at' => now()->format('Y-m-d H:i:s'),
            ],
            'tables' => [],
            'warnings' => [],
        ];

        foreach ($tables as $table) {
            $this->line(sprintf('  处理表 %s ...', $table));
            $exported = $service->exportTable($table);

            $result['tables'][$table] = [
                'rows' => $exported['rows'],
            ];
            $result['warnings'] = array_merge($result['warnings'], $exported['warnings']);

            $this->line(sprintf('    行数：%d', count($exported['rows'])));
        }

        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            $this->error('导出数据 JSON 编码失败');
            return self::FAILURE;
        }

        // 可选：对口令加密导出文件（明文密钥属敏感数据）
        $passphrase = $this->option('passphrase');
        if ($passphrase !== null && $passphrase !== '') {
            $json = openssl_encrypt($json, 'AES-256-CBC', hash('sha256', $passphrase), 0, substr(hash('sha256', $passphrase), 0, 16));
            if ($json === false) {
                $this->error('导出文件加密失败');
                return self::FAILURE;
            }
            $json = 'ENCRYPTED:' . $json;
        }

        if (!file_put_contents($file, $json)) {
            $this->error('写入导出文件失败：' . $file);
            return self::FAILURE;
        }

        $this->newLine();
        $this->info(sprintf('导出完成：%s', $file));

        if (!empty($result['warnings'])) {
            $this->newLine();
            $this->warn('存在解密失败的字段（已保留原密文）：');
            foreach (array_unique($result['warnings']) as $warning) {
                $this->warn('  - ' . $warning);
            }
        }

        if ($passphrase === null || $passphrase === '') {
            $this->newLine();
            $this->warn('注意：导出文件包含明文密钥，请妥善保管。建议使用 --passphrase 参数加密导出文件。');
        }

        return self::SUCCESS;
    }
}