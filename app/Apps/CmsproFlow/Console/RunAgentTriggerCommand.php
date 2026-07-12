<?php

namespace App\Apps\CmsproFlow\Console;

use App\Apps\CmsproFlow\Models\AgentRun;
use App\Apps\CmsproFlow\Models\AgentTrigger;
use App\Apps\CmsproFlow\Services\AgentTriggerService;
use Illuminate\Console\Command;

/**
 * 按触发器配置运行一次 Agent（供 CmsproTaskmgr cron 调度）
 */
class RunAgentTriggerCommand extends Command
{
    protected $signature = 'agent:run-trigger {triggerId : 触发器ID}';

    protected $description = '按 Agent 触发器配置运行一次 Agent（可被 CmsproTaskmgr 定时调度）';

    public function handle(AgentTriggerService $service): int
    {
        $triggerId = (int) $this->argument('triggerId');

        $trigger = AgentTrigger::find($triggerId);
        if ($trigger === null) {
            $this->error("触发器 #{$triggerId} 不存在");

            return self::FAILURE;
        }

        if ($trigger->status !== AgentTrigger::STATUS_ENABLED) {
            $this->warn("触发器 #{$triggerId} 已停用，跳过执行");

            return self::SUCCESS;
        }

        $this->info("开始执行 Agent 触发器 #{$triggerId}：{$trigger->name}");

        try {
            $run = $service->fire($trigger);

            $this->info("运行结束 run#{$run->id} 状态：{$run->status_name}，步数 {$run->steps_count}，Token {$run->total_tokens}");

            return $run->status === AgentRun::STATUS_FAILED ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("触发执行异常：{$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
