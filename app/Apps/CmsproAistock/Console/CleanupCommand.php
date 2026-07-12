<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\CrawlService;
use Illuminate\Console\Command;

/**
 * 数据清理命令
 * 每日凌晨3:00清理过期数据
 */
class CleanupCommand extends Command
{
    protected $signature = 'aistock:cleanup';
    protected $description = 'AI选股-数据清理：清理过期原始数据和采集日志';

    public function handle(CrawlService $crawlService): int
    {
        $this->info('开始清理过期数据...');

        $retentionDays = (int) $this->getConfigValue('data_retention_days', '30');
        $deleted = $crawlService->cleanupOldData($retentionDays);

        $this->info(sprintf('清理完成：共删除 %d 条过期数据', $deleted));

        return self::SUCCESS;
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = \App\Models\ConfigItem::where('code', 'app_cmspro_aistock_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
