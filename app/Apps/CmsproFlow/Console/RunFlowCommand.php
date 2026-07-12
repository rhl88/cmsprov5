<?php

namespace App\Apps\CmsproFlow\Console;

use App\Apps\CmsproFlow\Services\ExecutionEngine;
use Illuminate\Console\Command;

class RunFlowCommand extends Command
{
    protected $signature = 'flow:run {flowId : 流程ID}';

    protected $description = '在线执行指定工作流（可被 CmsproTaskmgr 调度）';

    public function handle(ExecutionEngine $engine): int
    {
        $flowId = (int) $this->argument('flowId');

        $this->info("开始执行流程 #{$flowId}");

        try {
            $log = $engine->executeFlow($flowId, \App\Apps\CmsproFlow\Models\Flow::RUN_MODE_ONLINE, 0);

            if ($log->status === \App\Apps\CmsproFlow\Models\FlowLog::STATUS_SUCCESS) {
                $this->info("流程执行成功，耗时 {$log->duration}ms，日志ID #{$log->id}");

                return self::SUCCESS;
            }

            $this->error("流程执行失败：{$log->error}");
            $this->line($log->output ?? '');

            return self::FAILURE;
        } catch (\Throwable $e) {
            $this->error("流程执行异常：{$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
