<?php

namespace App\Apps\Payment\Console;

use App\Apps\Payment\Models\NotifyRecord;
use App\Apps\Payment\Services\NotifyService;
use Illuminate\Console\Command;

class RetryPendingNotifications extends Command
{
    protected $signature = 'payment:retry-notifications';
    protected $description = '重试待发送的通知';

    public function handle(): int
    {
        $records = NotifyRecord::where('status', 0)
            ->where('retry_count', '>', 0)
            ->where('next_retry_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($records as $record) {
            try {
                app(NotifyService::class)->sendNotification($record);
                $count++;
            } catch (\Throwable $e) {
                $this->warn("通知重试失败: ID={$record->id} - {$e->getMessage()}");
            }
        }

        $this->info("已重试 {$count} 条通知");
        return self::SUCCESS;
    }
}
