<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\AgentRun;
use App\Apps\CmsproFlow\Models\AgentTrigger;
use App\Apps\CmsproFlow\Jobs\RunAgentJob;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Agent 触发器服务（Agent Runtime · P1-7 真实调度）
 *
 * 把「触发器配置」翻译成「一次 AgentLoopEngine 运行」，
 * 并负责三种触发方式（cron/webhook/event）的注册与注销。
 */
class AgentTriggerService
{
    public function __construct(
        protected AgentLoopEngine $engine
    ) {}

    /**
     * 创建触发器
     *
     * - cron：同步在 CmsproTaskmgr 建 Artisan 任务（agent:run-trigger {id}）
     * - webhook：生成唯一 token
     * - event：登记事件名（监听在 boot 时统一注册）
     */
    public function create(array $data): AgentTrigger
    {
        $type = (int) ($data['type'] ?? AgentTrigger::TYPE_CRON);

        if ($type === AgentTrigger::TYPE_WEBHOOK && empty($data['webhook_token'])) {
            $data['webhook_token'] = $this->generateToken();
        }

        $trigger = AgentTrigger::create($data);

        if ($type === AgentTrigger::TYPE_CRON) {
            $this->syncCronTask($trigger);
        }

        return $trigger->fresh();
    }

    /**
     * 更新触发器（cron 表达式或名称变更时同步任务）
     */
    public function update(AgentTrigger $trigger, array $data): AgentTrigger
    {
        $trigger->update($data);
        $trigger = $trigger->fresh();

        if ($trigger->type === AgentTrigger::TYPE_CRON) {
            $this->syncCronTask($trigger);
        }

        return $trigger;
    }

    /**
     * 删除触发器（cron 类型同步删对应 Taskmgr 任务）
     */
    public function delete(AgentTrigger $trigger): void
    {
        if ($trigger->type === AgentTrigger::TYPE_CRON && $trigger->task_id > 0) {
            $this->deleteCronTask($trigger->task_id);
        }

        $trigger->delete();
    }

    /**
     * 触发一次运行
     *
     * @param array $payload webhook body / event 载荷，用于渲染 goal 占位符
     * @param bool  $async   true 时入队异步执行（返回 PENDING 记录），false 同步跑完
     */
    public function fire(AgentTrigger $trigger, array $payload = [], bool $async = false): AgentRun
    {
        $goal = $this->renderGoal((string) $trigger->goal, $payload);

        $options = [
            'flow_id' => (int) $trigger->flow_id,
            'agent_def_id' => (int) $trigger->agent_def_id,
            'user_id' => (int) $trigger->user_id,
            'session_id' => MemoryService::newSessionId(),
            'goal' => $goal,
            'system_prompt' => $trigger->system_prompt,
            'model' => $trigger->model,
            'tools' => $trigger->tools ?? [],
            'max_steps' => $trigger->max_steps,
        ];

        if ($async) {
            $run = $this->engine->createPendingRun($options);
            RunAgentJob::dispatch($run->id, 'start');
        } else {
            $run = $this->engine->run($options);
        }

        $trigger->increment('trigger_count');
        $trigger->forceFill(['last_triggered_at' => now()->format('Y-m-d H:i:s')])->save();

        return $run;
    }

    /**
     * 渲染 goal 占位符 {{payload.key}} → payload 对应值（仅字符串替换，防注入）
     */
    public function renderGoal(string $template, array $payload): string
    {
        if (empty($payload) || !str_contains($template, '{{')) {
            return $template;
        }

        return preg_replace_callback('/\{\{\s*payload\.([a-zA-Z0-9_.]+)\s*\}\}/', function ($m) use ($payload) {
            $value = data_get($payload, $m[1]);
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
            return $value === null ? $m[0] : (string) $value;
        }, $template);
    }

    /**
     * 生成 webhook 唯一 token
     */
    public function generateToken(): string
    {
        do {
            $token = Str::random(48);
        } while (AgentTrigger::where('webhook_token', $token)->exists());

        return $token;
    }

    /**
     * 注册所有启用的 event 触发器监听（在 ServiceProvider::boot 调用）
     */
    public function registerEventListeners(): void
    {
        $triggers = AgentTrigger::where('type', AgentTrigger::TYPE_EVENT)
            ->where('status', AgentTrigger::STATUS_ENABLED)
            ->whereNotNull('event_name')
            ->get();

        foreach ($triggers as $trigger) {
            $triggerId = $trigger->id;
            Event::listen($trigger->event_name, function (...$args) use ($triggerId) {
                $fresh = AgentTrigger::find($triggerId);
                if ($fresh === null || $fresh->status !== AgentTrigger::STATUS_ENABLED) {
                    return;
                }

                $payload = $this->normalizeEventPayload($args);

                try {
                    $this->fire($fresh, $payload);
                } catch (\Throwable $e) {
                    Log::error('[AgentTrigger] event 触发失败', [
                        'trigger_id' => $triggerId,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
        }
    }

    /**
     * 归一化事件参数为 payload 数组
     */
    protected function normalizeEventPayload(array $args): array
    {
        if (empty($args)) {
            return [];
        }

        $first = $args[0];

        if (is_array($first)) {
            return $first;
        }

        if (is_object($first)) {
            return get_object_vars($first);
        }

        return ['value' => $first];
    }

    /**
     * 同步在 CmsproTaskmgr 创建/更新 cron 任务
     */
    protected function syncCronTask(AgentTrigger $trigger): void
    {
        $taskServiceClass = \App\Apps\CmsproTaskmgr\Services\TaskService::class;
        if (!class_exists($taskServiceClass)) {
            Log::warning('[AgentTrigger] 任务管理应用未安装，cron 触发器未注册调度', ['trigger_id' => $trigger->id]);
            return;
        }

        $taskService = app($taskServiceClass);
        $command = "agent:run-trigger {$trigger->id}";

        $payload = [
            'name' => 'Agent触发器：' . $trigger->name,
            'type' => 1, // Artisan
            'command' => $command,
            'cron_expression' => $trigger->cron_expression,
            'status' => $trigger->status === AgentTrigger::STATUS_ENABLED ? 1 : 0,
            'without_overlapping' => 1,
            'timeout' => 600,
            'description' => "Agent 触发器 #{$trigger->id} 定时调度",
        ];

        $taskModelClass = \App\Apps\CmsproTaskmgr\Models\Task::class;

        if ($trigger->task_id > 0 && class_exists($taskModelClass)) {
            $task = $taskModelClass::find($trigger->task_id);
            if ($task !== null) {
                $taskService->updateTask($task, $payload);
                return;
            }
        }

        $task = $taskService->createTask($payload);
        $trigger->forceFill(['task_id' => (int) ($task->id ?? 0)])->save();
    }

    /**
     * 删除 CmsproTaskmgr 任务
     */
    protected function deleteCronTask(int $taskId): void
    {
        $taskModelClass = \App\Apps\CmsproTaskmgr\Models\Task::class;
        if (!class_exists($taskModelClass)) {
            return;
        }

        $task = $taskModelClass::find($taskId);
        if ($task !== null) {
            $task->delete();
        }
    }
}
