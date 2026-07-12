<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\StockPoolService;
use Illuminate\Console\Command;

/**
 * 个股池更新命令
 * 每日8:00根据热点更新个股池
 */
class UpdatePoolCommand extends Command
{
    protected $signature = 'aistock:update-pool';
    protected $description = 'AI选股-个股池更新：根据热点分析结果更新个股池';

    public function handle(StockPoolService $stockPoolService): int
    {
        $this->info('开始更新个股池...');

        $stats = $stockPoolService->updatePool();

        $this->info(sprintf(
            '更新完成：新增 %d 支，移出 %d 支，保留 %d 支，错误 %d 个',
            $stats['added'],
            $stats['removed'],
            $stats['kept'],
            $stats['errors']
        ));

        return self::SUCCESS;
    }
}
