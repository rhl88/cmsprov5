<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\HotTopicService;
use App\Apps\CmsproAistock\Services\StockPoolService;
use Illuminate\Console\Command;

/**
 * 热点分析命令
 * 每2小时执行一次，处理未分析数据生成热点排名
 */
class AnalyzeHotCommand extends Command
{
    protected $signature = 'aistock:analyze-hot';
    protected $description = 'AI选股-热点分析：处理未分析数据生成热点排名';

    public function handle(HotTopicService $hotTopicService): int
    {
        $this->info('开始执行热点分析任务...');

        $stats = $hotTopicService->analyze();

        $this->info(sprintf(
            '分析完成：处理数据 %d 条，生成热点 %d 个，错误 %d 个',
            $stats['analyzed'],
            $stats['topics'],
            $stats['errors']
        ));

        return self::SUCCESS;
    }
}
