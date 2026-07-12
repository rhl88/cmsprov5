<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\SummaryService;
use Illuminate\Console\Command;

/**
 * 午盘总结命令
 * 每日11:30生成AI午盘分析
 */
class DailySummaryCommand extends Command
{
    protected $signature = 'aistock:daily-summary';
    protected $description = 'AI选股-午盘总结：生成AI午盘分析报告';

    public function handle(SummaryService $summaryService): int
    {
        $this->info('开始生成午盘总结...');

        $summary = $summaryService->generateSummary();

        if ($summary) {
            $statusText = $summary->status === 1 ? '已发布' : '草稿';
            $this->info(sprintf('午盘总结生成成功，状态：%s，日期：%s', $statusText, $summary->summary_date));
        } else {
            $this->info('午盘总结未生成（可能今日已生成或无数据）');
        }

        return self::SUCCESS;
    }
}
