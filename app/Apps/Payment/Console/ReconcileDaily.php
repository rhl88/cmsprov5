<?php

namespace App\Apps\Payment\Console;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Models\PayProject;
use App\Apps\Payment\Services\ReconciliationService;
use Illuminate\Console\Command;

class ReconcileDaily extends Command
{
    protected $signature = 'payment:reconcile-daily {--date= : 对账日期，默认昨天}';
    protected $description = '执行每日自动对账';

    public function handle(): int
    {
        $date = $this->option('date') ?? now()->subDay()->toDateString();

        $projects = PayProject::where('status', 1)->get();
        $channels = PayChannel::where('status', 1)->get();

        $count = 0;
        foreach ($projects as $project) {
            foreach ($channels as $channel) {
                try {
                    app(ReconciliationService::class)->createBatch(
                        $project->id,
                        $channel->id,
                        $date
                    );
                    $count++;
                } catch (\Throwable $e) {
                    $this->warn("对账失败: 项目{$project->id} 渠道{$channel->id} - {$e->getMessage()}");
                }
            }
        }

        $this->info("已完成 {$count} 个对账批次，日期: {$date}");
        return self::SUCCESS;
    }
}
