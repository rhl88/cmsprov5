<?php

namespace App\Apps\Onlinepay\Console;

use App\Apps\Onlinepay\Services\StatService;
use Illuminate\Console\Command;

class GenerateDailyStats extends Command
{
    protected $signature = 'onlinepay:generate-stats {--date= : 指定日期，默认昨天}';

    protected $description = '生成在线支付日统计';

    public function handle(): int
    {
        $date = $this->option('date');

        app(StatService::class)->generateDailyStats($date);

        $this->info('日统计生成完成');

        return self::SUCCESS;
    }
}
