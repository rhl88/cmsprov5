<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowCode;
use App\Apps\CmsproFlow\Models\FlowLog;
use App\Apps\CmsproFlow\Models\FlowNode;
use App\Apps\CmsproFlow\Models\FlowTraceStep;
use Illuminate\Support\Facades\Log;

/**
 * 工作流执行引擎
 *
 * 负责解析流程拓扑并按顺序执行节点。
 * - 在线模式：服务端执行支持在线执行的节点
 * - 桌面端模式：通过 WebSocket 下发流程定义给桌面客户端执行
 *
 * 路由机制：通过连线代码决定走向。
 * - 节点有多条出向连线时，按顺序执行每条连线的代码
 * - 连线代码返回 true → 走这条连线
 * - 连线无代码 → 作为默认（else），前面有代码的连线都不满足时走这条
 * - 连线只有一条时直接走，不执行代码
 *
 * 支持钩子扩展：before/after/error 事件，通过 NodeHandlerRegistry 注册。
 */
class ExecutionEngine
{
    public function __construct(
        protected NodeHandlerRegistry $registry
    ) {}

    /**
     * 执行流程
     *
     * @param int $flowId 流程ID
     * @param int $runMode 运行模式（1-在线 2-Win 3-Linux）
     * @param int $userId 执行用户ID
     * @return FlowLog 执行日志
     */
    public function executeFlow(int $flowId, int $runMode, int $userId): FlowLog
    {
        $flow = Flow::findOrFail($flowId);

        $log = FlowLog::create([
            'flow_id' => $flowId,
            'user_id' => $userId,
            'run_mode' => $runMode,
            'status' => FlowLog::STATUS_RUNNING,
            'start_at' => now(),
        ]);

        $startTime = microtime(true);
        $output = '';
        $error = '';
        $status = FlowLog::STATUS_SUCCESS;
        $trace = [];

        try {
            if ($runMode === Flow::RUN_MODE_ONLINE) {
                $result = $this->executeOnline($flow);
                $output = $result['output'];
                $trace = $result['trace'] ?? [];
                if (!$result['success']) {
                    $status = FlowLog::STATUS_FAILED;
                    $error = $result['error'];
                }
            } else {
                // 桌面端模式通过 WebSocket 下发，由调用方处理
                $output = '流程已下发至桌面客户端';
            }
        } catch (\Throwable $e) {
            $status = FlowLog::STATUS_FAILED;
            $error = $e->getMessage();
            Log::error('工作流执行异常', [
                'flow_id' => $flowId,
                'run_mode' => $runMode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        $duration = (int) ((microtime(true) - $startTime) * 1000);

        $log->update([
            'status' => $status,
            'output' => mb_substr($output, 0, 60000),
            'error' => mb_substr($error, 0, 60000),
            'end_at' => now(),
            'duration' => $duration,
        ]);

        // 落执行轨迹（供「运行调试」画布回放）
        $this->saveTrace($log->id, $flowId, $trace);

        return $log->fresh();
    }

    /**
     * 批量写入执行轨迹步骤
     *
     * @param int $logId 执行日志ID
     * @param int $flowId 流程ID
     * @param array $trace 轨迹序列（executeOnline 收集）
     */
    protected function saveTrace(int $logId, int $flowId, array $trace): void
    {
        if (empty($trace)) {
            return;
        }

        $now = now()->format('Y-m-d H:i:s');
        $rows = [];
        $stepNo = 0;

        foreach ($trace as $item) {
            $stepNo++;
            $resultData = $item['result_data'] ?? null;
            if ($resultData !== null) {
                $resultData = mb_substr((string) json_encode($resultData, JSON_UNESCAPED_UNICODE), 0, 60000);
            }
            $rows[] = [
                'log_id' => $logId,
                'flow_id' => $flowId,
                'step_no' => $stepNo,
                'kind' => $item['kind'] ?? FlowTraceStep::KIND_NODE,
                'node_no' => (string) ($item['node_no'] ?? ''),
                'app_alias' => (string) ($item['app_alias'] ?? ''),
                'from_node_no' => (string) ($item['from_node_no'] ?? ''),
                'to_node_no' => (string) ($item['to_node_no'] ?? ''),
                'status' => (int) ($item['status'] ?? FlowTraceStep::STATUS_SUCCESS),
                'message' => isset($item['message']) ? mb_substr((string) $item['message'], 0, 2000) : null,
                'result_data' => $resultData,
                'duration' => (int) ($item['duration'] ?? 0),
                'create_time' => $now,
            ];
        }

        // 分批插入，避免单次 SQL 过大
        foreach (array_chunk($rows, 200) as $chunk) {
            FlowTraceStep::insert($chunk);
        }
    }

    /**
     * 在线执行流程
     *
     * 按出边路由的分步执行：从起点节点开始，通过连线代码决定走向。
     * 支持出边指回已执行节点（循环回跳），由 max_iterations 护栏防死循环。
     *
     * @return array {success:bool, output:string, error:string}
     */
    protected function executeOnline(Flow $flow): array
    {
        $nodes = $flow->nodes()->orderBy('id')->get();
        $graph = $this->parseGraph($nodes, $flow);
        $realNodes = $graph['nodes'];
        $edges = $graph['edges'];
        $current = $graph['start'];

        $context = [
            'flow' => $flow,
            'output' => [],
            'outputs' => [],
        ];

        $outputs = [];
        $errors = [];
        $skipped = [];
        // 执行轨迹：按顺序记录走过的节点与连线，供「运行调试」画布回放
        $trace = [];

        $maxIterations = (int) config('cmspro.flow.flow_max_iterations', 100);
        $maxIterations = max(1, min($maxIterations, 10000));
        $iterations = 0;

        // 触发 before 钩子
        $context = $this->registry->triggerHook('before', $context);

        while ($current !== null && isset($realNodes[$current])) {
            $iterations++;
            if ($iterations > $maxIterations) {
                $errors[] = "已达到最大执行次数上限（{$maxIterations}），可能存在死循环，已终止";
                $outputs[] = "[护栏] 达到最大执行次数 {$maxIterations}，终止执行";
                break;
            }

            $node = $realNodes[$current];
            $handler = $this->registry->getHandler($node->app_alias);

            if ($handler === null) {
                $msg = "节点 {$node->app_alias} ({$node->node_no}) 无在线执行处理器，已跳过";
                $skipped[] = $msg;
                $outputs[] = "[跳过] " . $msg;
                $trace[] = [
                    'kind' => 'node',
                    'node_no' => (string) $node->node_no,
                    'app_alias' => (string) $node->app_alias,
                    'status' => FlowTraceStep::STATUS_SKIPPED,
                    'message' => $msg,
                    'duration' => 0,
                ];
                // 无处理器：按连线路由继续
                $next = $this->routeNext($edges, $current, $context);
                if ($next !== null) {
                    $trace[] = [
                        'kind' => 'line',
                        'from_node_no' => (string) $current,
                        'to_node_no' => (string) $next,
                        'status' => FlowTraceStep::STATUS_SUCCESS,
                    ];
                }
                $current = $next;
                continue;
            }

            try {
                $nodeStart = microtime(true);
                $result = $handler->execute($node->form_data ?? [], $context);
                $nodeDuration = (int) ((microtime(true) - $nodeStart) * 1000);

                $context['output'][] = [
                    'node_no' => $node->node_no,
                    'alias' => $node->app_alias,
                    'success' => $result['success'],
                    'message' => $result['message'],
                    'data' => $result['data'] ?? null,
                ];
                $context['outputs'][$node->node_no] = $result['data'] ?? null;

                $status = $result['success'] ? '[成功]' : '[失败]';
                $outputs[] = "{$status} 节点 {$node->app_alias}：{$result['message']}";

                $trace[] = [
                    'kind' => 'node',
                    'node_no' => (string) $node->node_no,
                    'app_alias' => (string) $node->app_alias,
                    'status' => $result['success'] ? FlowTraceStep::STATUS_SUCCESS : FlowTraceStep::STATUS_FAILED,
                    'message' => (string) $result['message'],
                    'result_data' => $result['data'] ?? null,
                    'duration' => $nodeDuration,
                ];

                if (!$result['success']) {
                    $errors[] = "节点 {$node->app_alias} 执行失败：{$result['message']}";
                    // 失败时停止执行后续节点
                    break;
                }

                // 触发 after 钩子
                $context['current_node'] = $node;
                $context['current_result'] = $result;
                $context = $this->registry->triggerHook('after', $context);

                // 决定下一节点：遍历出向连线，执行连线代码判断走向
                $next = $this->routeNext($edges, $current, $context);
                if ($next !== null) {
                    $trace[] = [
                        'kind' => 'line',
                        'from_node_no' => (string) $current,
                        'to_node_no' => (string) $next,
                        'status' => FlowTraceStep::STATUS_SUCCESS,
                    ];
                }
                $current = $next;
            } catch (\Throwable $e) {
                $errors[] = "节点 {$node->app_alias} 执行异常：{$e->getMessage()}";
                $outputs[] = "[异常] 节点 {$node->app_alias}：{$e->getMessage()}";

                $trace[] = [
                    'kind' => 'node',
                    'node_no' => (string) $node->node_no,
                    'app_alias' => (string) $node->app_alias,
                    'status' => FlowTraceStep::STATUS_FAILED,
                    'message' => (string) $e->getMessage(),
                    'duration' => 0,
                ];

                // 触发 error 钩子
                $this->registry->triggerHook('error', [
                    'flow' => $flow,
                    'node' => $node,
                    'error' => $e->getMessage(),
                ]);

                break;
            }
        }

        $output = implode("\n", $outputs);
        if (!empty($skipped)) {
            $output = implode("\n", $skipped) . "\n" . $output;
        }

        return [
            'success' => empty($errors),
            'output' => $output,
            'error' => implode("\n", $errors),
            'trace' => $trace,
        ];
    }

    /**
     * 连线路由：遍历出向连线，执行连线代码决定走向
     *
     * - 只有一条出边：直接走，不执行代码
     * - 多条出边：按顺序执行每条连线的代码
     *   - 有代码且返回 true → 走这条连线
     *   - 无代码 → 记为默认（else），有代码的连线都不满足时走这条
     * - 全部有代码的连线都不满足且无默认 → 返回 null（结束）
     *
     * @param array $edges 邻接表 [from => [{to, code}, ...]]
     * @param string $current 当前节点编号
     * @param array $context 执行上下文
     * @return string|null 下一节点编号，null 表示流程结束
     */
    protected function routeNext(array $edges, string $current, array $context): ?string
    {
        $outEdges = $edges[$current] ?? [];
        if (empty($outEdges)) {
            return null;
        }

        // 只有一条出边：直接走
        if (count($outEdges) === 1) {
            return $outEdges[0]['to'];
        }

        // 多条出边：遍历执行连线代码
        $defaultTarget = null;
        foreach ($outEdges as $edge) {
            $code = $edge['code'] ?? '';

            // 无代码的连线作为默认（else）
            if (empty(trim($code))) {
                if ($defaultTarget === null) {
                    $defaultTarget = $edge['to'];
                }
                continue;
            }

            // 有代码：执行判断，true 则走这条
            if ($this->evaluateLineCode($code, $context)) {
                return $edge['to'];
            }
        }

        // 所有有代码的连线都不满足 → 走默认
        return $defaultTarget;
    }

    /**
     * 执行连线代码，返回布尔值
     *
     * 代码中可使用 $context（上下文含 current_node/current_result/outputs 等）和 $result（当前节点执行结果）。
     * 返回 true 表示走这条连线，false 或其他值表示不走。
     *
     * @param string $code PHP 代码
     * @param array $context 执行上下文
     * @return bool
     */
    protected function evaluateLineCode(string $code, array $context): bool
    {
        try {
            $result = $context['current_result'] ?? [];
            $closure = function ($context, $result) use ($code) {
                return eval('?>' . $code);
            };
            $ret = $closure($context, $result);
            return $ret === true;
        } catch (\Throwable $e) {
            Log::error('连线代码执行异常', [
                'code' => mb_substr($code, 0, 200),
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * 解析流程为图结构（真实节点表 + 出边邻接表含连线代码 + 起点）
     *
     * @param $nodes FlowNode 集合
     * @param Flow $flow 流程实例
     * @return array{nodes:array<string,FlowNode>, edges:array<string,array{to:string,code:string}[]>, start:?string}
     */
    protected function parseGraph($nodes, Flow $flow): array
    {
        $realNodes = [];
        $lines = [];

        foreach ($nodes as $node) {
            if ($node->isLine()) {
                $lines[] = $node;
            } else {
                $realNodes[$node->node_no] = $node;
            }
        }

        // 加载连线代码 [input_id->output_id => content]
        $lineCodes = [];
        $codes = FlowCode::where('flow_id', $flow->id)
            ->where('type', FlowCode::TYPE_LINE)
            ->get();
        foreach ($codes as $code) {
            $key = $code->input_id . '->' . $code->output_id;
            $lineCodes[$key] = $code->content;
        }

        // 构建出边邻接表（保序，含连线代码）
        $edges = [];
        foreach ($lines as $line) {
            $from = $line->input_id;
            $to = $line->output_id;
            $key = $from . '->' . $to;
            if (!isset($edges[$from])) {
                $edges[$from] = [];
            }
            $edges[$from][] = [
                'to' => $to,
                'code' => $lineCodes[$key] ?? '',
            ];
        }

        // 定位起点：优先 flow_start，其次入度为 0 的节点
        $start = null;
        foreach ($realNodes as $no => $node) {
            if ($node->app_alias === 'flow_start') {
                $start = $no;
                break;
            }
        }

        if ($start === null) {
            $hasInput = [];
            foreach ($lines as $line) {
                $hasInput[$line->output_id] = true;
            }
            foreach ($realNodes as $no => $node) {
                if (!isset($hasInput[$no])) {
                    $start = $no;
                    break;
                }
            }
        }

        return [
            'nodes' => $realNodes,
            'edges' => $edges,
            'start' => $start,
        ];
    }
}
