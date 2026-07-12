<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\AgentRun;
use App\Apps\CmsproFlow\Models\AgentRunStep;
use App\Apps\CmsproFlow\Models\AgentApproval;
use App\Apps\CmsproFlow\Models\AgentDef;
use App\Apps\CmsproFlow\Models\Flow;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Agent 自主循环引擎（Agent Runtime · P0-1）
 *
 * 把「静态 DAG 一次性顺序执行」升级为「AI 自主决策的 ReAct 循环」：
 * LLM 每步自主决定调用哪个工具（tool_choice=auto），执行工具并回填结果，
 * 循环直到 LLM 给出最终答案或达到步数护栏上限。
 *
 * 与 ExecutionEngine（保留）并存；与 AiHandler 的单节点工具回填共享 ToolRegistry。
 */
class AgentLoopEngine
{
    public function __construct(
        protected ToolRegistry $registry,
        protected MemoryService $memory
    ) {}

    /**
     * 执行一次 Agent 运行（同步：建记录 + 跑完 ReAct 循环）
     *
     * @param array $options {
     *   flow_id?:int, user_id?:int, session_id?:string, goal:string, system_prompt?:string,
     *   model?:string, tools?:string[], max_steps?:int
     * }
     * @return AgentRun 运行记录（含最终状态）
     */
    public function run(array $options): AgentRun
    {
        $run = $this->createPendingRun($options);

        return $this->startRun($run);
    }

    /**
     * 创建一条待执行运行记录（PENDING），不启动循环
     *
     * 供异步入队使用：先落库拿到 run_id，再由队列 Job 调 startRun/runById 执行。
     *
     * @param array $options 同 run()
     */
    public function createPendingRun(array $options): AgentRun
    {
        $agentDefId = (int) ($options['agent_def_id'] ?? 0);

        // 若引用了可复用 Agent 实体，用其定义填充缺省参数（请求显式传入的同名参数优先）
        if ($agentDefId > 0) {
            $agentDef = AgentDef::find($agentDefId);
            if ($agentDef !== null && $agentDef->isEnabled()) {
                if (trim((string) ($options['system_prompt'] ?? '')) === '' && trim((string) $agentDef->persona) !== '') {
                    $options['system_prompt'] = $agentDef->persona;
                }
                if (trim((string) ($options['model'] ?? '')) === '' && trim((string) $agentDef->model) !== '') {
                    $options['model'] = $agentDef->model;
                }
                if (empty($options['tools']) && is_array($agentDef->tools) && !empty($agentDef->tools)) {
                    $options['tools'] = $agentDef->tools;
                }
                if (!isset($options['approval_tools']) && is_array($agentDef->approval_tools) && !empty($agentDef->approval_tools)) {
                    $options['approval_tools'] = $agentDef->approval_tools;
                }
                if (empty($options['max_steps']) && (int) $agentDef->max_steps > 0) {
                    $options['max_steps'] = (int) $agentDef->max_steps;
                }
            } else {
                // 引用的 Agent 不存在或已停用：不套用其配置，仅保留 agent_def_id 记录
                $agentDefId = 0;
            }
        }

        $goal = trim((string) ($options['goal'] ?? ''));
        $flowId = (int) ($options['flow_id'] ?? 0);
        $userId = (int) ($options['user_id'] ?? 0);
        $sessionId = trim((string) ($options['session_id'] ?? ''));
        $systemPrompt = (string) ($options['system_prompt'] ?? '你是一个自主智能体，请使用可用工具逐步完成用户目标，完成后直接给出最终答案。');
        $model = (string) ($options['model'] ?? config('cmspro.flow.aiproxy_model', 'deepseek-chat'));

        $toolWhitelist = $options['tools'] ?? [];
        if (!is_array($toolWhitelist)) {
            $toolWhitelist = [];
        }

        // 需人工审批的工具名单（P2-11 人在环路）
        $approvalTools = $options['approval_tools'] ?? [];
        if (!is_array($approvalTools)) {
            $approvalTools = [];
        }
        $approvalTools = array_values(array_unique(array_filter(array_map('strval', $approvalTools))));

        // 步数护栏：默认取配置，硬上限 50
        $maxSteps = (int) ($options['max_steps'] ?? config('cmspro.flow.agent_max_steps', 10));
        $maxSteps = max(1, min($maxSteps, 50));

        return AgentRun::create([
            'flow_id' => $flowId,
            'agent_def_id' => $agentDefId,
            'user_id' => $userId,
            'session_id' => $sessionId,
            'goal' => $goal,
            'system_prompt' => $systemPrompt,
            'model' => $model,
            'tools' => $toolWhitelist,
            'approval_tools' => $approvalTools,
            'status' => AgentRun::STATUS_PENDING,
            'max_steps' => $maxSteps,
        ]);
    }

    /**
     * 按运行记录 ID 启动执行（供队列 Job 调用）
     */
    public function runById(int $runId): AgentRun
    {
        $run = AgentRun::find($runId);
        if ($run === null) {
            throw new \RuntimeException("运行记录 #{$runId} 不存在");
        }

        return $this->startRun($run);
    }

    /**
     * 启动一条已创建的运行记录（组装上下文 + 跑 ReAct 循环）
     *
     * 从 run 现有字段读取 goal/tools/session 等，置 RUNNING 后进入 loop。
     */
    public function startRun(AgentRun $run): AgentRun
    {
        $goal = trim((string) $run->goal);
        $userId = (int) $run->user_id;
        $sessionId = trim((string) $run->session_id);
        $systemPrompt = (string) $run->system_prompt;

        $run->status = AgentRun::STATUS_RUNNING;
        $run->start_at = now();
        $run->save();

        $startTime = microtime(true);

        if ($goal === '') {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, $startTime, null, '运行目标 goal 不能为空', AgentRun::STOP_INVALID);
        }

        $toolWhitelist = is_array($run->tools) ? $run->tools : [];
        $toolSchemas = $this->registry->toOpenAiSchemas($toolWhitelist);
        if (empty($toolSchemas)) {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, $startTime, null, '无可用工具，请检查工具白名单配置', AgentRun::STOP_INVALID);
        }

        // 工具执行上下文（复用 Handler 上下文约定）
        $flow = $run->flow_id > 0 ? Flow::find($run->flow_id) : null;
        $context = [
            'flow' => $flow,
            'agent_run_id' => $run->id,
            'output' => [],
            'outputs' => [],
        ];

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // 会话短期记忆：注入历史对话（system 之后、本次 goal 之前）
        if ($sessionId !== '') {
            foreach ($this->memory->loadMessages($sessionId, $userId, 0, (int) $run->agent_def_id) as $historyMessage) {
                $messages[] = $historyMessage;
            }
        }

        $messages[] = ['role' => 'user', 'content' => $goal];

        return $this->loop($run, $messages, $context, $toolSchemas, 0, $startTime);
    }

    /**
     * 续跑一次被中断/达到上限的运行
     *
     * 从 messages_snapshot 恢复上下文，从 next_step 起继续 ReAct 循环。
     *
     * @param array $options { max_steps?:int 续跑时可覆盖运行的步数上限 }
     */
    public function resume(AgentRun $run, array $options = []): AgentRun
    {
        if (!$run->isResumable()) {
            $run->error = '当前运行状态不支持续跑';
            return $run;
        }

        // 续跑可覆盖步数上限（受硬上限 50 约束）
        $overrideMax = (int) ($options['max_steps'] ?? 0);
        if ($overrideMax > 0) {
            $run->max_steps = max(1, min($overrideMax, 50));
        }

        $messages = json_decode((string) $run->messages_snapshot, true);
        if (!is_array($messages) || empty($messages)) {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, microtime(true), null, '续跑失败：消息快照缺失或损坏', AgentRun::STOP_INVALID);
        }

        $toolWhitelist = is_array($run->tools) ? $run->tools : [];
        $toolSchemas = $this->registry->toOpenAiSchemas($toolWhitelist);
        if (empty($toolSchemas)) {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, microtime(true), null, '续跑失败：无可用工具', AgentRun::STOP_INVALID);
        }

        $flow = $run->flow_id > 0 ? Flow::find($run->flow_id) : null;
        $context = [
            'flow' => $flow,
            'agent_run_id' => $run->id,
            'output' => [],
            'outputs' => [],
        ];

        // 标记续跑：状态回到 RUNNING，续跑次数 +1
        $run->status = AgentRun::STATUS_RUNNING;
        $run->resume_count = (int) $run->resume_count + 1;
        $run->error = null;
        $run->end_at = null;
        $run->save();

        return $this->loop($run, $messages, $context, $toolSchemas, (int) $run->next_step, microtime(true));
    }

    /**
     * 审批决定后恢复运行（P2-11 人在环路）
     *
     * 从暂停快照恢复上下文（末尾为 assistant 的 tool_calls，尚无 tool 结果）：
     * - approved=true ：正常执行本轮全部工具并回填结果，随后进入下一轮 ReAct
     * - approved=false：把每个 tool_call 回填为「已被人工拒绝执行」结果，让 LLM 换方案后继续
     *
     * @param bool        $approved 是否批准
     * @param string|null $comment  审批意见（拒绝时作为回填结果的一部分）
     */
    public function resumeFromApproval(AgentRun $run, bool $approved, ?string $comment = null): AgentRun
    {
        if (!$run->isWaitingApproval()) {
            $run->error = '当前运行状态不支持审批恢复';
            return $run;
        }

        $messages = json_decode((string) $run->messages_snapshot, true);
        if (!is_array($messages) || empty($messages)) {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, microtime(true), null, '审批恢复失败：消息快照缺失或损坏', AgentRun::STOP_INVALID);
        }

        // 快照末尾应为 assistant 的 tool_calls 消息
        $lastMessage = end($messages);
        $toolCalls = is_array($lastMessage) ? ($lastMessage['tool_calls'] ?? []) : [];
        if (empty($toolCalls)) {
            return $this->finishRun($run, AgentRun::STATUS_FAILED, microtime(true), null, '审批恢复失败：未找到待执行的工具调用', AgentRun::STOP_INVALID);
        }

        $toolWhitelist = is_array($run->tools) ? $run->tools : [];
        $toolSchemas = $this->registry->toOpenAiSchemas($toolWhitelist);

        $flow = $run->flow_id > 0 ? Flow::find($run->flow_id) : null;
        $context = [
            'flow' => $flow,
            'agent_run_id' => $run->id,
            'output' => [],
            'outputs' => [],
        ];

        $startTime = microtime(true);
        $stepNo = (int) $run->steps_count;

        // 状态回到 RUNNING，续跑次数 +1
        $run->status = AgentRun::STATUS_RUNNING;
        $run->resume_count = (int) $run->resume_count + 1;
        $run->error = null;
        $run->end_at = null;
        $run->save();

        // 回填本轮每个工具调用的结果（批准=真实执行；拒绝=固定拒绝结果）
        foreach ($toolCalls as $call) {
            $callId = $call['id'] ?? '';
            $fnName = $call['function']['name'] ?? '';
            $rawArgs = $call['function']['arguments'] ?? '{}';
            $arguments = json_decode($rawArgs, true);
            if (!is_array($arguments)) {
                $arguments = [];
            }

            if ($approved) {
                $toolStart = microtime(true);
                $toolResult = $this->registry->execute($fnName, $arguments, $context);
                $toolLatency = (int) round((microtime(true) - $toolStart) * 1000);
                $resultText = $this->stringifyToolResult($toolResult);
                $toolSuccess = !empty($toolResult['success']) ? 1 : 0;
            } else {
                $resultText = '该工具调用已被人工拒绝执行' . ($comment ? ('，原因：' . $comment) : '') . '。请调整方案或改用其他方式。';
                $toolLatency = 0;
                $toolSuccess = 0;
            }

            $stepNo++;
            $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_ACTION, [
                'tool_name' => $fnName,
                'tool_arguments' => $arguments,
                'tool_success' => $toolSuccess,
                'observation' => $resultText,
                'latency_ms' => $toolLatency,
                'error' => $toolSuccess === 0 ? mb_substr($resultText, 0, 2000) : null,
            ]);

            $messages[] = [
                'role' => 'tool',
                'tool_call_id' => $callId,
                'content' => $resultText,
            ];
        }

        $run->steps_count = $stepNo;
        $run->save();

        // 从暂停时保存的轮次（next_step）继续，进入下一轮 ReAct
        return $this->loop($run, $messages, $context, $toolSchemas, (int) $run->next_step, $startTime);
    }

    /**
     * ReAct 主循环（run 与 resume 共用）
     *
     * @param int $startStep 已完成的循环轮数（续跑时 = next_step，首跑 = 0）
     */
    protected function loop(AgentRun $run, array $messages, array $context, array $toolSchemas, int $startStep, float $startTime): AgentRun
    {
        $model = (string) $run->model;
        $timeout = (int) config('cmspro.flow.agent_step_timeout', 60);
        $baseUrl = (string) config('cmspro.flow.aiproxy_base_url', 'http://localhost/v1');
        $apiKey = (string) config('cmspro.flow.aiproxy_api_key', '');
        $tokenBudget = (int) config('cmspro.flow.agent_token_budget', 50000);
        $maxDuration = (int) config('cmspro.flow.agent_max_duration', 300);
        $repeatLimit = max(2, (int) config('cmspro.flow.agent_loop_repeat_limit', 3));

        // 有效步数上限：续跑时若已触顶，按配置临时抬高，避免续跑即刻再次触顶（受硬上限 50 约束）
        $maxSteps = (int) $run->max_steps;
        if ($startStep >= $maxSteps) {
            $maxSteps = $startStep + (int) config('cmspro.flow.agent_max_steps', 10);
        }
        $maxSteps = max(1, min($maxSteps, 50));

        // token 与步骤累计以运行记录现值为基准（续跑时接续）
        $promptTokens = (int) $run->prompt_tokens;
        $completionTokens = (int) $run->completion_tokens;
        $totalTokens = (int) $run->total_tokens;
        $stepNo = (int) $run->steps_count;

        // 死循环检测：记录最近一次工具调用签名及其连续重复次数
        $lastSignature = '';
        $repeatCount = 0;

        try {
            for ($step = $startStep + 1; $step <= $maxSteps; $step++) {
                // 整体运行超时护栏（按本次执行窗口计，续跑不累计历史耗时）
                if ($maxDuration > 0 && (microtime(true) - $startTime) > $maxDuration) {
                    $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step - 1, $messages);
                    return $this->finishRun($run, AgentRun::STATUS_INTERRUPTED, $startTime, '（已达到运行时间上限，提前中断）', null, AgentRun::STOP_TIMEOUT);
                }

                // 逐步 Tracing：记录本次 LLM 调用耗时
                $llmStart = microtime(true);
                $response = Http::timeout($timeout)
                    ->withHeaders([
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post(rtrim($baseUrl, '/') . '/chat/completions', [
                        'model' => $model,
                        'messages' => $messages,
                        'tools' => $toolSchemas,
                        'tool_choice' => 'auto',
                    ]);
                $llmLatency = (int) round((microtime(true) - $llmStart) * 1000);

                if (!$response->successful()) {
                    $stepNo++;
                    $llmError = 'LLM 调用失败：HTTP ' . $response->status() . ' - ' . mb_substr($response->body(), 0, 2000);
                    $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_OBSERVATION, [
                        'observation' => $llmError,
                        'latency_ms' => $llmLatency,
                        'error' => mb_substr($llmError, 0, 2000),
                    ]);
                    $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step - 1, $messages);
                    return $this->finishRun($run, AgentRun::STATUS_INTERRUPTED, $startTime, null, 'LLM 调用失败：HTTP ' . $response->status(), AgentRun::STOP_LLM_ERROR);
                }

                $json = $response->json();
                $choice = $json['choices'][0]['message'] ?? [];
                $usage = $json['usage'] ?? [];
                // 本步 token 增量（逐步 Tracing）
                $stepPromptTokens = (int) ($usage['prompt_tokens'] ?? 0);
                $stepCompletionTokens = (int) ($usage['completion_tokens'] ?? 0);
                $stepTotalTokens = (int) ($usage['total_tokens'] ?? 0);
                $promptTokens += $stepPromptTokens;
                $completionTokens += $stepCompletionTokens;
                $totalTokens += $stepTotalTokens;

                $toolCalls = $choice['tool_calls'] ?? [];

                // 无工具调用 → LLM 给出最终答案，运行成功结束
                if (empty($toolCalls)) {
                    $stepNo++;
                    $finalContent = (string) ($choice['content'] ?? '');
                    $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_FINAL, [
                        'thought' => $finalContent,
                        'latency_ms' => $llmLatency,
                        'prompt_tokens' => $stepPromptTokens,
                        'completion_tokens' => $stepCompletionTokens,
                        'total_tokens' => $stepTotalTokens,
                    ]);
                    // 收敛成功：清空快照
                    $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step, null);
                    return $this->finishRun($run, AgentRun::STATUS_SUCCESS, $startTime, $finalContent, null, AgentRun::STOP_COMPLETED);
                }

                // 记录本步思考
                $stepNo++;
                $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_THOUGHT, [
                    'thought' => (string) ($choice['content'] ?? ''),
                    'latency_ms' => $llmLatency,
                    'prompt_tokens' => $stepPromptTokens,
                    'completion_tokens' => $stepCompletionTokens,
                    'total_tokens' => $stepTotalTokens,
                ]);

                // 追加 assistant 的 tool_calls 消息
                $messages[] = [
                    'role' => 'assistant',
                    'content' => $choice['content'] ?? null,
                    'tool_calls' => $toolCalls,
                ];

                // 人在环路（P2-11）：本轮若有工具命中审批名单，暂停等待人工审批
                $approvalTools = is_array($run->approval_tools) ? $run->approval_tools : [];
                if (!empty($approvalTools)) {
                    $hitTools = [];
                    foreach ($toolCalls as $call) {
                        $fn = $call['function']['name'] ?? '';
                        if ($fn !== '' && in_array($fn, $approvalTools, true)) {
                            $hitTools[] = $fn;
                        }
                    }
                    if (!empty($hitTools)) {
                        // 暂停点：assistant(tool_calls) 已入 messages，尚未回填任何 tool 结果
                        // next_step 置为当前轮，审批通过后从本轮的工具执行继续
                        $stepNo++;
                        $summary = '待审批工具：' . implode('、', array_unique($hitTools));
                        $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_APPROVAL, [
                            'observation' => $summary,
                        ]);
                        $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step - 1, $messages);

                        AgentApproval::create([
                            'run_id' => $run->id,
                            'user_id' => (int) $run->user_id,
                            'step_no' => $stepNo,
                            'tool_calls' => $toolCalls,
                            'summary' => $summary,
                            'status' => AgentApproval::STATUS_PENDING,
                        ]);

                        return $this->finishRun($run, AgentRun::STATUS_WAITING_APPROVAL, $startTime, null, null, AgentRun::STOP_PENDING_APPROVAL);
                    }
                }

                // 逐个执行工具并回填
                $callSignatures = [];
                foreach ($toolCalls as $call) {
                    $callId = $call['id'] ?? '';
                    $fnName = $call['function']['name'] ?? '';
                    $rawArgs = $call['function']['arguments'] ?? '{}';
                    $arguments = json_decode($rawArgs, true);
                    if (!is_array($arguments)) {
                        $arguments = [];
                    }

                    // 死循环签名：工具名 + 归一化参数（键排序后 JSON）
                    $normalizedArgs = $arguments;
                    ksort($normalizedArgs);
                    $callSignatures[] = $fnName . '|' . json_encode($normalizedArgs, JSON_UNESCAPED_UNICODE);

                    $toolStart = microtime(true);
                    $toolResult = $this->registry->execute($fnName, $arguments, $context);
                    $toolLatency = (int) round((microtime(true) - $toolStart) * 1000);
                    $resultText = $this->stringifyToolResult($toolResult);
                    $toolSuccess = !empty($toolResult['success']) ? 1 : 0;

                    $stepNo++;
                    $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_ACTION, [
                        'tool_name' => $fnName,
                        'tool_arguments' => $arguments,
                        'tool_success' => $toolSuccess,
                        'observation' => $resultText,
                        'latency_ms' => $toolLatency,
                        'error' => $toolSuccess === 0 ? mb_substr($resultText, 0, 2000) : null,
                    ]);

                    $messages[] = [
                        'role' => 'tool',
                        'tool_call_id' => $callId,
                        'content' => $resultText,
                    ];
                }

                // 本轮循环末尾持久化快照与游标（供中断后续跑）
                $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step, $messages);

                // 死循环检测：本轮工具调用集合与上轮完全相同则连续计数，达阈值判定死循环
                sort($callSignatures);
                $signature = implode(';;', $callSignatures);
                if ($signature !== '' && $signature === $lastSignature) {
                    $repeatCount++;
                } else {
                    $repeatCount = 1;
                    $lastSignature = $signature;
                }
                if ($repeatCount >= $repeatLimit) {
                    $stepNo++;
                    $loopMsg = "检测到连续 {$repeatCount} 次重复的工具调用，判定为死循环，提前终止。";
                    $this->recordStep($run->id, $stepNo, AgentRunStep::TYPE_OBSERVATION, [
                        'observation' => $loopMsg,
                        'error' => $loopMsg,
                    ]);
                    $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, $step, $messages);
                    return $this->finishRun($run, AgentRun::STATUS_MAX_STEPS, $startTime, '（检测到重复循环，提前终止）', null, AgentRun::STOP_LOOP_DETECTED);
                }

                // token 预算护栏：超预算提前结束（保留快照供续跑）
                if ($tokenBudget > 0 && $totalTokens >= $tokenBudget) {
                    return $this->finishRun($run, AgentRun::STATUS_MAX_STEPS, $startTime, '（已达到 token 预算上限，提前结束）', null, AgentRun::STOP_TOKEN_BUDGET);
                }
            }

            // 循环自然结束仍未收敛 → 达到步数上限（保留快照供续跑）
            return $this->finishRun($run, AgentRun::STATUS_MAX_STEPS, $startTime, '（已达到最大步数上限，未得到最终答案）', null, AgentRun::STOP_MAX_STEPS);

        } catch (\Throwable $e) {
            Log::channel('daily')->error('[Flow] AgentLoopEngine 运行异常', [
                'run_id' => $run->id,
                'error' => $e->getMessage(),
            ]);
            // 异常中断：保留当前快照与游标供续跑
            $this->syncCounters($run, $promptTokens, $completionTokens, $totalTokens, $stepNo, null, $messages);
            return $this->finishRun($run, AgentRun::STATUS_INTERRUPTED, $startTime, null, 'Agent 运行中断：' . $e->getMessage(), AgentRun::STOP_EXCEPTION);
        }
    }

    /**
     * 同步运行计数与快照到运行记录
     *
     * @param int|null $nextStep 下次续跑起始步序；null 表示不更新（保持原值）
     * @param array|null $messages 消息快照；null 表示清空（收敛成功时）
     */
    protected function syncCounters(AgentRun $run, int $promptTokens, int $completionTokens, int $totalTokens, int $stepNo, ?int $nextStep, ?array $messages): void
    {
        $run->prompt_tokens = $promptTokens;
        $run->completion_tokens = $completionTokens;
        $run->total_tokens = $totalTokens;
        $run->steps_count = $stepNo;
        if ($nextStep !== null) {
            $run->next_step = $nextStep;
        }
        $run->messages_snapshot = $messages === null ? null : json_encode($messages, JSON_UNESCAPED_UNICODE);
    }

    /**
     * 记录一条运行步骤
     */
    protected function recordStep(int $runId, int $stepNo, string $type, array $data): void
    {
        AgentRunStep::create(array_merge([
            'run_id' => $runId,
            'step_no' => $stepNo,
            'type' => $type,
        ], $data));
    }

    /**
     * 回填并返回运行记录
     *
     * @param string|null $stopReason 终止原因码（AgentRun::STOP_*）
     */
    protected function finishRun(AgentRun $run, int $status, float $startTime, ?string $finalOutput, ?string $error, ?string $stopReason = null): AgentRun
    {
        $run->status = $status;
        if ($stopReason !== null) {
            $run->stop_reason = $stopReason;
        }
        if ($finalOutput !== null) {
            $run->final_output = mb_substr($finalOutput, 0, 60000);
        }
        if ($error !== null) {
            $run->error = mb_substr($error, 0, 5000);
        }
        $run->end_at = now();
        $run->duration = (int) round((microtime(true) - $startTime) * 1000);
        $run->save();

        $fresh = $run->fresh();

        // 会话短期记忆写回：仅在成功收敛时记录本轮对话，避免中断/达上限态污染记忆
        if ($fresh && $fresh->status === AgentRun::STATUS_SUCCESS
            && trim((string) $fresh->session_id) !== '' && trim((string) $fresh->goal) !== '') {
            try {
                $this->memory->recordRun($fresh);
            } catch (\Throwable $e) {
                Log::channel('daily')->error('[Flow] AgentLoopEngine 记忆写回失败', [
                    'run_id' => $fresh->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $fresh;
    }

    /**
     * 将工具执行结果转为传给 LLM 的文本（防上下文膨胀，截断 8000 字符）
     */
    protected function stringifyToolResult(array $toolResult): string
    {
        $payload = [
            'success' => $toolResult['success'] ?? false,
            'message' => $toolResult['message'] ?? '',
            'data' => $toolResult['data'] ?? null,
        ];
        $text = json_encode($payload, JSON_UNESCAPED_UNICODE);
        return mb_substr($text ?: '', 0, 8000);
    }
}
