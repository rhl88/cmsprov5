<?php

namespace App\Apps\CmsproAistock\Console;

use App\Apps\CmsproAistock\Services\AlertService;
use Illuminate\Console\Command;

/**
 * 异动监控命令
 * 交易时间每5分钟执行，监控个股池异动
 */
class MonitorAlertCommand extends Command
{
    protected $signature = 'aistock:monitor-alert';
    protected $description = 'AI选股-异动监控：交易时间监控个股池异动';

    public function handle(AlertService $alertService): int
    {
        // 检查是否为交易时间
        if (!$this->isTradingTime()) {
            $this->info('当前非交易时间，跳过异动监控');
            return self::SUCCESS;
        }

        $this->info('开始执行异动监控任务...');

        $stats = $alertService->monitor();

        $this->info(sprintf(
            '监控完成：监控个股 %d 支，生成异动 %d 条，错误 %d 个',
            $stats['monitored'],
            $stats['alerts'],
            $stats['errors']
        ));

        return self::SUCCESS;
    }

    /**
     * 判断是否为交易时间
     */
    protected function isTradingTime(): bool
    {
        $now = now();

        // 检查是否为工作日
        $workdays = config('apps.cmspro.aistock.trading.workdays', [1, 2, 3, 4, 5]);
        if (!in_array((int) $now->format('N'), $workdays)) {
            return false;
        }

        // 检查是否在交易时段内
        $sessions = config('apps.cmspro.aistock.trading.sessions', []);
        $currentTime = $now->format('H:i');

        foreach ($sessions as $session) {
            if ($currentTime >= $session['start'] && $currentTime <= $session['end']) {
                return true;
            }
        }

        return false;
    }
}
