<?php

namespace App\Apps\CmsproFlow\Jobs;

use App\Apps\CmsproFlow\Models\AgentRun;
use App\Apps\CmsproFlow\Services\AgentLoopEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Agent 异步执行任务（Agent Runtime · P1-8）
 *
 * 把 ReAct 循环放到队列 worker 中执行，避免 HTTP 请求长时间阻塞。
 * 入口先用 AgentLoopEngine::createPendingRun() 落一条 PENDING 记录拿到 run_id，
 * 再 dispatch 本 Job，worker 中按 action 调 runById（首次执行）或 resume（续跑）。
 *
 * 不自动重试（tries=1）：Agent 执行含 LLM 计费与工具副作用，重放会重复扣费/产生副作用，
 * 失败后由 P1-5 的手动续跑机制处理。failed() 钩子把 run 落终态，杜绝永久 PENDING。
 */
class RunAgentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** 不自动重试：避免 LLM 重复计费与工具副作用重放 */
    public int $tries = 1;

    /** 单次执行超时（秒），与 Agent 最大执行时长护栏对齐 */
    public int $timeout = 1800;

    /**
     * @param int    $runId  运行记录 ID
     * @param string $action 执行动作：start=首次执行，resume=续跑，approve=审批通过恢复，reject=审批拒绝恢复
     */
    public function __construct(
        public int $runId,
        public string $action = 'start'
    ) {}

    public function handle(AgentLoopEngine $engine): void
    {
        if ($this->action === 'resume') {
            $run = AgentRun::find($this->runId);
            if ($run === null) {
                Log::warning('Agent 异步续跑：运行记录不存在', ['run_id' => $this->runId]);
                return;
            }
            $engine->resume($run);
            return;
        }

        // 审批恢复（P2-11 人在环路）
        if ($this->action === 'approve' || $this->action === 'reject') {
            $run = AgentRun::find($this->runId);
            if ($run === null) {
                Log::warning('Agent 异步审批恢复：运行记录不存在', ['run_id' => $this->runId]);
                return;
            }
            $engine->resumeFromApproval($run, $this->action === 'approve');
            return;
        }

        $engine->runById($this->runId);
    }

    /**
     * Job 彻底失败兜底：把运行记录落为失败终态，避免永久停留在 PENDING/RUNNING。
     */
    public function failed(Throwable $e): void
    {
        Log::error('Agent 异步执行失败', [
            'run_id' => $this->runId,
            'action' => $this->action,
            'message' => $e->getMessage(),
        ]);

        $run = AgentRun::find($this->runId);
        if ($run === null) {
            return;
        }

        // 仅当仍处于未完成态（排队/运行中/待审批）时兜底落失败，避免覆盖已产生的终态
        if (!in_array($run->status, [AgentRun::STATUS_PENDING, AgentRun::STATUS_RUNNING, AgentRun::STATUS_WAITING_APPROVAL], true)) {
            return;
        }

        $run->status = AgentRun::STATUS_FAILED;
        $run->stop_reason = AgentRun::STOP_EXCEPTION;
        $run->error = '异步执行异常：' . $e->getMessage();
        if ($run->end_at === null) {
            $run->end_at = now();
        }
        $run->save();
    }
}
