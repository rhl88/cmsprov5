<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\CrawlService;
use Illuminate\Console\Command;

/**
 * 数据采集命令
 * 每5分钟执行一次，内部按平台频率判断是否采集
 */
class CrawlDataCommand extends Command
{
    protected $signature = 'aistock:crawl';
    protected $description = 'AI选股-数据采集：遍历启用平台按频率采集';

    public function handle(CrawlService $crawlService): int
    {
        $this->info('开始执行数据采集任务...');

        $stats = $crawlService->crawl();

        $this->info(sprintf(
            '采集完成：平台 %d 个，任务 %d 个，数据 %d 条，错误 %d 个',
            $stats['platforms'],
            $stats['tasks'],
            $stats['data_count'],
            $stats['errors']
        ));

        return self::SUCCESS;
    }
}
