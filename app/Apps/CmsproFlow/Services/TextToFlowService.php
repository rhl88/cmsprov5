<?php

namespace App\Apps\CmsproFlow\Services;

use App\Apps\CmsproFlow\Models\Flow;
use App\Apps\CmsproFlow\Models\FlowAgent;
use App\Apps\CmsproFlow\Models\FlowNode;
use App\Apps\CmsproFlow\Models\FlowTemplate;
use App\Apps\CmsproFlow\Models\NodeApp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Text-to-Flow 服务
 *
 * 将用户自然语言描述自动解析并创建工作流。
 *
 * 三阶段设计：
 * 1. Parser    — 调用 Aiproxy 理解用户意图，输出 JSON 节点拓扑
 * 2. Builder   — 将 JSON 节点拓扑写入 Flow + FlowNode 表
 * 3. Validator — 校验生成的流程是否可执行
 */
class TextToFlowService
{
    /**
     * AI 模型调用配置（默认取自框架配置，可被所选模型覆盖）
     */
    protected string $aiBaseUrl;
    protected string $aiApiKey;
    protected string $aiModel;

    /**
     * 当前是否已解析到可用的模型凭证（api_base + api_key 均已配置）
     */
    protected bool $modelResolved = false;

    /**
     * 节点处理器注册表（用于校验 handler 可用性）
     */
    protected NodeHandlerRegistry $registry;

    /**
     * AI 模型配置服务（解析用户可用凭证）
     */
    protected FlowModelService $modelService;

    /**
     * 节点类型 → NodeApp.alias 映射
     */
    protected array $typeToAlias = [
        'start' => 'flow_start',
        'end' => 'flow_end',
        'relay' => 'flow_relay',
        'code' => 'flow_code',
        'api' => 'api_interface',
        'http' => 'http',
        'database' => 'database',
        'app_call' => 'app_call',
        'ai' => 'ai_model',
        'file_import' => 'file_import',
        'file_export' => 'file_export',
        'download' => 'download',
        'upload' => 'upload',
        'file_copy' => 'file_copy',
        'folder_open' => 'folder_open',
        'folder_put' => 'folder_put',
        'delete_file' => 'delete_file',
        'zip' => 'zip',
        'unzip' => 'unzip',
    ];

    /**
     * 当前可用的节点类型映射（type → alias），按运行模式动态生成
     */
    protected array $availableTypes = [];

    /**
     * 当前可用节点类型的 prompt 说明文本
     */
    protected string $availableTypesPrompt = '';

    public function __construct(NodeHandlerRegistry $registry, FlowModelService $modelService)
    {
        $this->registry = $registry;
        $this->modelService = $modelService;
        $this->aiBaseUrl = config('cmspro.flow.aiproxy_base_url', env('AIPROXY_BASE_URL', 'http://localhost/v1'));
        $this->aiApiKey = config('cmspro.flow.aiproxy_api_key', env('AIPROXY_API_KEY', ''));
        $this->aiModel = config('cmspro.flow.aiproxy_model', env('AIPROXY_MODEL', 'deepseek-chat'));
    }

    /**
     * 根据运行模式构建可用的节点类型列表（动态）
     *
     * 从数据库读取当前 run_mode 下可用的节点应用，生成 type→alias 映射和 prompt 说明文本。
     * 基础节点（start/end/relay/code）始终可用；其余节点按 handler 筛选。
     *
     * @param int|null $runMode 运行模式（null=不筛选，返回全部启用节点）
     * @return array {types: array, prompt: string}
     */
    protected function buildAvailableNodeTypes(?int $runMode): array
    {
        // 基础节点（始终可用，type 与 alias 有映射关系）
        $types = [
            'start' => 'flow_start',
            'end' => 'flow_end',
            'relay' => 'flow_relay',
            'code' => 'flow_code',
        ];

        $promptLines = [
            '- start: 开始节点，参数 {interval}',
            '- end: 结束节点，无参数',
            '- relay: 中继/流转节点，用于纯流转、过渡、分支汇合等不需要执行任何逻辑的场景，原样传递上游数据，参数 {remark}',
            '- code: 执行自定义 PHP 代码，仅当需要执行自定义逻辑时使用，参数 {code} 必须提供有效代码，禁止留空',
        ];

        // 运行模式 → handler 标识映射
        $modeHandlerMap = [
            Flow::RUN_MODE_ONLINE => 'online',
            Flow::RUN_MODE_WIN => 'windows',
            Flow::RUN_MODE_LINUX => 'linux',
        ];
        $requiredHandler = $modeHandlerMap[$runMode] ?? null;
        $allowEmptyHandler = in_array($runMode, [Flow::RUN_MODE_WIN, Flow::RUN_MODE_LINUX], true);

        // 从数据库读取启用的节点应用（排除基础节点）
        $apps = NodeApp::where('status', NodeApp::STATUS_ENABLED)
            ->whereNotIn('alias', array_values($types))
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        foreach ($apps as $app) {
            // 按运行模式筛选 handler
            if ($requiredHandler !== null) {
                $handlers = $app->handler ?: [];
                if (empty($handlers)) {
                    if (!$allowEmptyHandler) {
                        continue;
                    }
                } elseif (!in_array($requiredHandler, $handlers, true)) {
                    continue;
                }
            }

            // 用 alias 作为 type（AI 按此 type 返回，解析时直接映射）
            $type = $app->alias;
            $types[$type] = $app->alias;

            // 生成 prompt 说明：从 config.fields 提取参数名
            $config = $app->config ?: [];
            $fields = $config['fields'] ?? [];
            $fieldNames = [];
            foreach ($fields as $f) {
                $name = $f['name'] ?? '';
                if ($name !== '') {
                    $fieldNames[] = $name;
                }
            }
            $paramsStr = !empty($fieldNames) ? '{' . implode(', ', $fieldNames) . '}' : '无参数';
            $desc = isset($config['description']) ? mb_substr((string) $config['description'], 0, 80) : $app->name;
            $promptLines[] = '- ' . $type . ': ' . $app->name . '，' . $desc . '，参数 ' . $paramsStr;
        }

        return [
            'types' => $types,
            'prompt' => implode("\n", $promptLines),
        ];
    }

    /**
     * 设置当前可用的节点类型（供 prompt 和解析使用）
     */
    protected function setAvailableNodeTypes(?int $runMode): void
    {
        $result = $this->buildAvailableNodeTypes($runMode);
        $this->availableTypes = $result['types'];
        $this->availableTypesPrompt = $result['prompt'];
    }

    /**
     * 按用户 / 所选模型解析 AI 调用凭证，覆盖默认配置。
     *
     * 解析成功（存在启用模型）后，后续 parseIntent/parseSuggestion/parseRefine
     * 的 Http 调用即使用该模型的 api_base/api_key/model。
     *
     * @param int      $userId  当前用户ID
     * @param int|null $modelId 用户在设计器中选择的模型ID（可选）
     * @return bool             是否解析到可用凭证（含 api_base 与 api_key）
     */
    public function useUserModel(int $userId, ?int $modelId = null): bool
    {
        $model = $this->modelService->resolveForUser($userId, $modelId);
        if (!$model) {
            $this->modelResolved = false;
            return false;
        }

        $apiBase = trim((string) $model->api_base);
        $apiKey = (string) $model->getDecryptedApiKey();

        if ($apiBase !== '') {
            $this->aiBaseUrl = $apiBase;
        }
        if ($apiKey !== '') {
            $this->aiApiKey = $apiKey;
        }
        if (!empty($model->model)) {
            $this->aiModel = $model->model;
        }

        $this->modelResolved = ($apiBase !== '' && $apiKey !== '');
        return $this->modelResolved;
    }

    /**
     * AI 优化提示词
     *
     * 将用户随手写的任务描述改写得更清晰、具体、结构化，便于后续
     * createFlowFromPrompt 更准确地生成工作流。调用前需先 useUserModel()
     * 解析可用模型凭证。
     *
     * @param string $text 用户原始提示词
     * @return array{success:bool, optimized?:string, error?:string}
     */
    public function optimizePrompt(string $text): array
    {
        $systemPrompt = <<<'PROMPT'
你是工作流提示词优化专家。用户会给你一段用于「AI 生成工作流」的任务描述，你需要将其改写得更清晰、具体、可执行：
- 补全隐含的触发条件、执行步骤、输入输出
- 明确关键参数（时间、来源、目标、处理方式等）
- 保持用户原意，不臆造不存在的业务
- 用一段简洁的中文陈述，不要分点罗列，不要添加任何解释、前后缀或代码块
直接返回优化后的任务描述文本本身。
PROMPT;

        try {
            $response = $this->aiHttpClient()
                ->post(rtrim($this->aiBaseUrl, '/') . '/chat/completions', [
                    'model' => $this->aiModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $text],
                    ],
                    'temperature' => 0.4,
                    'max_tokens' => 1024,
                ]);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'error' => $this->formatUpstreamError($response),
                ];
            }

            $json = $response->json();
            $content = trim((string) ($json['choices'][0]['message']['content'] ?? ''));
            // 清理可能的 Markdown 代码块包装
            $content = trim(preg_replace('/^```[a-z]*\s*|\s*```$/i', '', $content));

            if ($content === '') {
                return ['success' => false, 'error' => 'AI 返回内容为空'];
            }

            return ['success' => true, 'optimized' => $content];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'AI 调用异常：' . $e->getMessage()];
        }
    }

    /**
     * 构建调用 AI（OpenAI 兼容接口）的 HTTP 客户端。
     *
     * 统一封装超时、重试、鉴权头与内容类型，避免多处重复。
     *
     * 超时策略：连接超时 10s，整体超时 60s（AI 生成耗时较长）。
     * 重试策略：仅对连接失败/网络超时重试 2 次（间隔 1s），
     * 不对 4xx/5xx 业务错误重试（throw:false 保证重试耗尽后返回响应而非抛异常）。
     *
     * 注意：此处 withoutVerifying() 关闭了 TLS 证书校验。
     * 原因：当前部署的 PHP 环境未配置 CA 证书包（curl.cainfo / openssl.cafile 为空），
     * 对外 HTTPS 调用会抛出 "cURL error 60: SSL certificate problem"。
     * 该做法存在中间人攻击风险，仅作为环境未就绪时的临时措施；
     * 正式环境应在 php.ini 配置 cacert.pem 后移除本行，恢复证书校验。
     *
     * @return \Illuminate\Http\Client\PendingRequest
     */
    protected function aiHttpClient()
    {
        return Http::connectTimeout(10)
            ->timeout(60)
            ->retry(2, 1000, function ($exception) {
                // 仅对连接失败/超时等网络抖动重试，避免对 4xx/5xx 业务错误做无意义重试
                return $exception instanceof \Illuminate\Http\Client\ConnectionException;
            }, throw: false)
            ->withoutVerifying()
            ->withHeaders([
                'Authorization' => 'Bearer ' . $this->aiApiKey,
                'Content-Type' => 'application/json',
            ]);
    }

    /**
     * 格式化上游 AI 调用失败信息
     *
     * 上游（OpenAI 兼容网关）返回非 2xx 时，响应体通常形如
     * {"error":{"message":"...","type":"...","code":"..."}}。
     * 仅返回 HTTP 状态码不利于定位（如 400 可能是模型不存在、
     * 账号未订阅、参数超限等），故提取上游 error.message 一并返回，
     * 并记录日志便于排查。
     *
     * @param \Illuminate\Http\Client\Response $response
     * @return string 面向用户可读、含上游原因的错误信息
     */
    protected function formatUpstreamError($response): string
    {
        $status = $response->status();
        $body = $response->json();
        $detail = '';
        if (is_array($body) && isset($body['error'])) {
            if (is_array($body['error'])) {
                $detail = $body['error']['message'] ?? ($body['error']['type'] ?? '');
            } elseif (is_string($body['error'])) {
                $detail = $body['error'];
            }
        }
        // 兜底：无结构化 error 字段时截取原始响应体片段
        if ($detail === '') {
            $detail = mb_substr(trim((string) $response->body()), 0, 300);
        }

        Log::error('TextToFlow 上游 AI 调用失败', [
            'status' => $status,
            'model' => $this->aiModel,
            'base_url' => $this->aiBaseUrl,
            'detail' => $detail,
        ]);

        return $detail !== ''
            ? 'Aiproxy 调用失败：HTTP ' . $status . '（' . $detail . '）'
            : 'Aiproxy 调用失败：HTTP ' . $status;
    }

    /**
     * 入口：用户一句话 → 创建工作流
     *
     * @param string $prompt      用户自然语言输入
     * @param int    $userId      用户ID
     * @param bool   $useTemplate 是否优先尝试模板匹配（阶段2启用）
     * @return array {success: bool, flow_id: int|null, message: string, agent_id: int}
     */
    public function createFlowFromPrompt(string $prompt, int $userId, bool $useTemplate = false, ?int $runMode = null, int $parentId = 0): array
    {
        // 1. 创建 AI 记录
        $agent = FlowAgent::create([
            'user_id' => $userId,
            'user_prompt' => $prompt,
            'source' => FlowAgent::SOURCE_LLM,
            'status' => FlowAgent::STATUS_PENDING,
        ]);

        try {
            // 2. 尝试模板匹配（阶段2功能，阶段1暂不启用）
            if ($useTemplate) {
                $template = $this->matchTemplate($prompt);
                if ($template !== null) {
                    $result = $this->buildFromTemplate($template, $prompt, $userId, $agent);
                    if ($result['success']) {
                        return $result;
                    }
                    // 模板匹配失败，回退到 LLM
                    $agent->update(['source' => FlowAgent::SOURCE_LLM]);
                }
            }

            // 3. LLM 解析意图（按指定运行模式构建可用节点列表）
            $this->setAvailableNodeTypes($runMode ?? Flow::RUN_MODE_ONLINE);
            $llmResult = $this->parseIntent($prompt);
            if (!$llmResult['success']) {
                $agent->update([
                    'status' => FlowAgent::STATUS_FAILED,
                    'error_message' => $llmResult['error'],
                ]);
                return [
                    'success' => false,
                    'flow_id' => null,
                    'message' => 'AI 解析失败：' . $llmResult['error'],
                    'agent_id' => $agent->id,
                ];
            }

            $definition = $llmResult['definition'];

            // 4. 更新 agent 记录
            $agent->update([
                'llm_response' => json_encode($llmResult['raw_response'], JSON_UNESCAPED_UNICODE),
                'parsed_definition' => json_encode($definition, JSON_UNESCAPED_UNICODE),
            ]);

            // 5. 创建工作流
            $buildResult = $this->buildFlow($definition, $prompt, $userId, $agent, $runMode, $parentId);

            return $buildResult;

        } catch (\Throwable $e) {
            Log::error('TextToFlow 异常', [
                'prompt' => $prompt,
                'user_id' => $userId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $agent->update([
                'status' => FlowAgent::STATUS_FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'flow_id' => null,
                'message' => '系统异常：' . $e->getMessage(),
                'agent_id' => $agent->id,
            ];
        }
    }

    // ──────────────────────────────────────────────
    //  Parser：调用 Aiproxy 理解用户意图
    // ──────────────────────────────────────────────

    /**
     * 调用 Aiproxy 解析用户意图，输出工作流节点拓扑
     */
    protected function parseIntent(string $prompt): array
    {
        $systemPrompt = <<<'PROMPT'
你是一个 CmsPro Flow 工作流生成助手。

用户会用自然语言描述一个自动化任务，你需要：
1. 理解用户意图
2. 将任务拆解为工作流节点
3. 输出 JSON 格式的工作流定义

可用的节点类型：
PROMPT;
        $systemPrompt .= $this->availableTypesPrompt . "\n";
        $systemPrompt .= <<<'PROMPT'

连线路由机制（重要）：
- 连线可以携带条件代码（PHP），代码返回 true 时走这条连线
- 连线无代码时作为默认路径（else），前面有代码的连线都不满足时走这条
- 当一个节点只有一条出边时，使用 relay 中继节点直接流转，无需也不应使用 code 节点
- 当一个节点有多条出边时，按顺序执行每条连线的代码，第一个返回 true 的连线被执行
- 代码中可用 $context（上下文）和 $result（当前节点执行结果）
- 示例：return $result['success'] === true; 或 return 1 > 2;

可用的触发方式：
- manual: 手动触发
- cron: 定时触发，参数 {expression}
- webhook: HTTP 回调触发

你**必须**输出严格合法的 JSON，格式如下：
{
    "task_name": "任务名称",
    "description": "任务描述（一句话）",
    "trigger": {"type": "manual|cron|webhook", "cron": "0 3 * * *"},
    "nodes": [
        {"idx": 1, "type": "start", "name": "开始", "params": {}},
        {"idx": 2, "type": "api", "name": "节点名", "params": {"url": "", "method": "GET", "params": ""}},
        {"idx": 3, "type": "ai", "name": "节点名", "params": {"model": "deepseek-chat", "system_prompt": "", "user_message": ""}},
        {"idx": 4, "type": "end", "name": "结束", "params": {}}
    ],
    "edges": [
        {"from": 1, "to": 2, "label": "数据流向描述", "code": ""},
        {"from": 2, "to": 3, "label": "成功时", "code": "return $result['success'] === true;"},
        {"from": 2, "to": 4, "label": "失败时", "code": ""}
    ]
}

注意事项：
- nodes 必须包含 start 和 end 节点
- edges 必须连通所有节点，从 start 可达 end
- 需要条件分支时，从一个节点连多条边，每条边用 code 字段控制走向
- 无 code 的连线作为默认路径（else）
- 不要编造不存在的 API 地址或应用接口
- 参数尽量完整，缺失的用空字符串
- 所有 JSON 字段名使用双引号
- 不要包含任何注释或额外文本
PROMPT;

        try {
            $response = $this->aiHttpClient()
                ->post(rtrim($this->aiBaseUrl, '/') . '/chat/completions', [
                    'model' => $this->aiModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 4096,
                ]);

            if (!$response->successful()) {
                return [
                    'success' => false,
                    'error' => $this->formatUpstreamError($response),
                ];
            }

            $json = $response->json();
            $content = $json['choices'][0]['message']['content'] ?? '';

            // 清理可能的 Markdown 代码块包装
            $content = preg_replace('/^```json\s*|\s*```$/i', '', trim($content));

            $definition = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'success' => false,
                    'error' => 'AI 返回非合法 JSON：' . json_last_error_msg(),
                ];
            }

            // 校验必要字段
            if (empty($definition['nodes']) || empty($definition['edges'])) {
                return [
                    'success' => false,
                    'error' => 'AI 返回缺少 nodes 或 edges 字段',
                ];
            }

            return [
                'success' => true,
                'definition' => $definition,
                'raw_response' => $json,
            ];

        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => 'AI 调用异常：' . $e->getMessage(),
            ];
        }
    }

    // ──────────────────────────────────────────────
    //  Builder：将节点定义写入数据库
    // ──────────────────────────────────────────────

    /**
     * 将解析后的定义构建为 Flow 和 FlowNode
     */
    protected function buildFlow(array $definition, string $prompt, int $userId, FlowAgent $agent, ?int $runMode = null, int $parentId = 0): array
    {
        // 1. 创建 Flow（运行模式由调用方指定，默认在线执行）
        $flowRunMode = $runMode ?? Flow::RUN_MODE_ONLINE;

        // 事务包裹全部写入（Flow + 节点 + 连线 + 连线代码 + agent 关联），
        // 任一步失败则整体回滚，避免产生「有流程无节点」的脏数据
        $flow = \Illuminate\Support\Facades\DB::transaction(function () use (
            $definition, $userId, $agent, $flowRunMode, $parentId
        ) {
            $flow = Flow::create([
            'type' => Flow::TYPE_FLOW,
            'run_mode' => $flowRunMode,
            'user_id' => $userId,
            'parent_id' => $parentId,
            'template_id' => 0,
            'agent_source' => 'llm',
            'name' => mb_substr($definition['task_name'] ?? 'AI创建的流程', 0, 100),
            'description' => mb_substr($definition['description'] ?? '', 0, 500),
            'status' => Flow::STATUS_ENABLED,
            'debug' => 0,
        ]);

        // 2. 构建节点映射
        $nodeMap = []; // idx => FlowNode
        $typeCounters = []; // 各类节点计数器

        foreach ($definition['nodes'] as $nodeDef) {
            $idx = $nodeDef['idx'];
            $type = $nodeDef['type'];
            // 兜底：code 节点未提供有效代码时降级为 relay，避免产生空代码节点
            if ($type === 'code' && empty(trim((string)($nodeDef['params']['code'] ?? '')))) {
                $type = 'relay';
            }
            $alias = $this->availableTypes[$type] ?? 'flow_relay';

            // 计数器
            if (!isset($typeCounters[$type])) {
                $typeCounters[$type] = 0;
            }
            $typeCounters[$type]++;

            // 确定节点编号：start/end 用固定别名，其他用 type + 序号
            if ($type === 'start') {
                $nodeNo = 'start';
            } elseif ($type === 'end') {
                $nodeNo = 'end';
            } else {
                $nodeNo = $type . '_' . $typeCounters[$type];
            }

            $formData = $nodeDef['params'] ?? [];

            $flowNode = FlowNode::create([
                'flow_id' => $flow->id,
                'node_no' => (string) $nodeNo,
                'app_id' => 0,
                'app_alias' => $alias,
                'form_data' => $formData,
                // 业务节点的 input_id/output_id 存空串（连线关系单独存于 LINE_NODE_NO 行）；
                // 表列为 NOT NULL DEFAULT ''，传 null 会违反非空约束
                'input_id' => '',
                'output_id' => '',
                'position_x' => $idx * 200,
                'position_y' => 100,
                'is_code' => 0,
            ]);

            $nodeMap[$idx] = $flowNode;
        }

        // 3. 创建连线
        foreach ($definition['edges'] as $edgeDef) {
            $fromIdx = $edgeDef['from'];
            $toIdx = $edgeDef['to'];
            $label = $edgeDef['label'] ?? '';
            $lineCode = $edgeDef['code'] ?? '';

            $fromNode = $nodeMap[$fromIdx] ?? null;
            $toNode = $nodeMap[$toIdx] ?? null;

            if ($fromNode === null || $toNode === null) {
                continue;
            }

            // 连线作为 node_no='0' 的 FlowNode 记录
            $lineNode = FlowNode::create([
                'flow_id' => $flow->id,
                'node_no' => FlowNode::LINE_NODE_NO,
                'app_id' => 0,
                'app_alias' => '',
                'form_data' => ['label' => $label],
                'input_id' => (string) $fromNode->node_no,
                'output_id' => (string) $toNode->node_no,
                'position_x' => 0,
                'position_y' => 0,
                'is_code' => !empty(trim($lineCode)) ? 1 : 0,
            ]);

            // 连线代码写入 FlowCode 表
            if (!empty(trim($lineCode))) {
                \App\Apps\CmsproFlow\Models\FlowCode::create([
                    'flow_id' => $flow->id,
                    'node_id' => $lineNode->id,
                    'type' => \App\Apps\CmsproFlow\Models\FlowCode::TYPE_LINE,
                    'input_id' => (string) $fromNode->node_no,
                    'output_id' => (string) $toNode->node_no,
                    'content' => $lineCode,
                ]);
            }
        }

        // 4. 更新 agent 记录
        $agent->update([
            'flow_id' => $flow->id,
            'status' => FlowAgent::STATUS_CREATED,
        ]);

            return $flow;
        });

        return [
            'success' => true,
            'flow_id' => $flow->id,
            'message' => '工作流创建成功：' . $flow->name,
            'agent_id' => $agent->id,
        ];
    }

    // ──────────────────────────────────────────────
    //  AI 补充节点：基于当前流程上下文建议下游节点
    // ──────────────────────────────────────────────

    /**
     * 在设计器中，选中一个节点后让 AI 建议其下游节点
     *
     * 不落库，仅返回建议的节点与连线结构供前端预览/插入。
     *
     * @param array  $context    当前流程上下文 {nodes: [...], lines: [...]}
     * @param string $fromNodeNo 选中节点的 node_no（新节点将从此节点连出）
     * @param string $hint       用户补充说明（可为空）
     * @return array {success: bool, nodes: array, edges: array, message: string}
     */
    public function suggestNextNodes(array $context, string $fromNodeNo, string $hint = '', ?int $runMode = null): array
    {
        $nodes = $context['nodes'] ?? [];
        $lines = $context['lines'] ?? [];

        // 定位选中节点
        $fromNode = null;
        foreach ($nodes as $node) {
            if ((string) ($node['node_no'] ?? '') === $fromNodeNo) {
                $fromNode = $node;
                break;
            }
        }
        if ($fromNode === null) {
            return ['success' => false, 'nodes' => [], 'edges' => [], 'message' => '未找到选中的节点'];
        }

        // 按运行模式构建可用节点列表（须在 buildContextSummary 之前，后者依赖 availableTypes）
        $this->setAvailableNodeTypes($runMode);

        // 组装当前流程摘要（供 LLM 理解上下文）
        $summary = $this->buildContextSummary($nodes, $lines);

        $llmResult = $this->parseSuggestion($summary, $fromNode, $hint);
        if (!$llmResult['success']) {
            return ['success' => false, 'nodes' => [], 'edges' => [], 'message' => 'AI 建议失败：' . $llmResult['error']];
        }

        return [
            'success' => true,
            'nodes' => $llmResult['nodes'],
            'edges' => $llmResult['edges'],
            'message' => 'AI 已生成 ' . count($llmResult['nodes']) . ' 个建议节点',
        ];
    }

    /**
     * 组装当前流程的文本摘要
     */
    protected function buildContextSummary(array $nodes, array $lines): string
    {
        $aliasToType = array_flip($this->availableTypes);

        // 批量查出节点应用的中文名，便于 AI 理解每个节点在做什么
        $aliases = [];
        foreach ($nodes as $node) {
            $alias = $node['app_alias'] ?? '';
            if ($alias !== '') { $aliases[$alias] = true; }
        }
        $aliasToName = [];
        if (!empty($aliases)) {
            $aliasToName = NodeApp::whereIn('alias', array_keys($aliases))
                ->pluck('name', 'alias')
                ->toArray();
        }

        $nodeParts = [];
        foreach ($nodes as $node) {
            $alias = $node['app_alias'] ?? '';
            $type = $aliasToType[$alias] ?? $alias;
            $nodeNo = $node['node_no'] ?? '';
            $appName = $aliasToName[$alias] ?? '';

            $line = sprintf('[%s] 类型=%s', $nodeNo, $type);
            if ($appName !== '') {
                $line .= ' 应用=' . $appName;
            }
            // 携带节点关键参数摘要，帮助 AI 理解节点的具体配置
            $paramSummary = $this->summarizeFormData($node['form_data'] ?? []);
            if ($paramSummary !== '') {
                $line .= ' 参数={' . $paramSummary . '}';
            }
            $nodeParts[] = $line;
        }

        // 连线携带分支标签与是否带条件代码，帮助 AI 理解流程走向
        $lineParts = [];
        foreach ($lines as $line) {
            $from = $line['input_id'] ?? '';
            $to = $line['output_id'] ?? '';
            $seg = $from . ' -> ' . $to;
            $label = $line['form_data']['name'] ?? '';
            if ($label !== '') {
                $seg .= ' [标签:' . $label . ']';
            }
            if (!empty($line['is_code'])) {
                $seg .= ' [带条件代码]';
            }
            $lineParts[] = $seg;
        }

        return "现有节点：\n" . implode("\n", $nodeParts)
            . "\n\n现有连线：\n" . (empty($lineParts) ? '（无）' : implode("\n", $lineParts));
    }

    /**
     * 将节点表单数据压缩成简短的参数摘要
     *
     * 仅取标量值、跳过空值，每个值截断 40 字符，最多 4 项，
     * 避免上下文过长同时让 AI 了解节点关键配置。
     */
    protected function summarizeFormData(array $formData): string
    {
        $parts = [];
        foreach ($formData as $key => $value) {
            if (count($parts) >= 4) { break; }
            if (!is_scalar($value)) { continue; }
            $str = trim((string) $value);
            if ($str === '') { continue; }
            if (mb_strlen($str) > 40) {
                $str = mb_substr($str, 0, 40) . '…';
            }
            $parts[] = $key . '=' . $str;
        }
        return implode(', ', $parts);
    }

    /**
     * 调用 Aiproxy 生成下游节点建议
     */
    protected function parseSuggestion(string $summary, array $fromNode, string $hint): array
    {
        $aliasToType = array_flip($this->availableTypes);
        $fromType = $aliasToType[$fromNode['app_alias'] ?? ''] ?? ($fromNode['app_alias'] ?? '');
        $fromNo = $fromNode['node_no'] ?? '';

        $hintLine = $hint !== '' ? "用户补充说明：{$hint}\n" : '';

        $systemPrompt = <<<'PROMPT'
你是一个 CmsPro Flow 工作流补全助手。
用户已有一个工作流，选中了其中一个节点，希望你为该节点补充合理的下游节点。

可用的节点类型：
PROMPT;
        $systemPrompt .= $this->availableTypesPrompt . "\n";
        $systemPrompt .= <<<'PROMPT'

连线路由机制：
- 连线可携带条件代码（PHP），返回 true 时走这条连线
- 连线无代码时作为默认路径（else）
- 代码中可用 $context（上下文）和 $result（当前节点执行结果）
- 示例：return $result['success'] === true;

你**必须**输出严格合法的 JSON，格式如下（node_no 使用 "ai_new_1" 这样的临时编号，不要与现有节点重复）：
{
    "nodes": [
        {"node_no": "ai_new_1", "type": "ai", "name": "节点名", "params": {"model": "deepseek-chat", "system_prompt": "", "user_message": ""}}
    ],
    "edges": [
        {"from": "选中节点编号", "to": "ai_new_1", "label": "", "code": ""}
    ]
}

注意事项：
- 只补充选中节点之后的下游节点，通常 1~3 个
- edges 的 from 必须包含选中节点编号，串联新增节点
- 如果流程尚未结束且合适，可补充 end 节点
- 需要条件分支时，从一个节点连多条边，用 code 字段控制走向
- 不要重复已有节点，不要修改已有节点
- 不要编造不存在的 API 地址
- 所有 JSON 字段名使用双引号，不要包含任何注释或额外文本
PROMPT;

        $userPrompt = "当前工作流：\n{$summary}\n\n选中的节点：编号={$fromNo}，类型={$fromType}\n{$hintLine}请为选中节点补充合理的下游节点。";

        try {
            $response = $this->aiHttpClient()
                ->post(rtrim($this->aiBaseUrl, '/') . '/chat/completions', [
                    'model' => $this->aiModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 2048,
                ]);

            if (!$response->successful()) {
                return ['success' => false, 'error' => $this->formatUpstreamError($response)];
            }

            $json = $response->json();
            $content = $json['choices'][0]['message']['content'] ?? '';
            $content = preg_replace('/^```json\s*|\s*```$/i', '', trim($content));

            $suggestion = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['success' => false, 'error' => 'AI 返回非合法 JSON：' . json_last_error_msg()];
            }

            $rawNodes = $suggestion['nodes'] ?? [];
            $rawEdges = $suggestion['edges'] ?? [];
            if (empty($rawNodes)) {
                return ['success' => false, 'error' => 'AI 未返回可用的建议节点'];
            }

            // 转换为前端可直接插入的结构（附带 app_alias）
            $nodes = [];
            foreach ($rawNodes as $n) {
                $type = $n['type'] ?? 'relay';
                $nodes[] = [
                    'node_no' => (string) ($n['node_no'] ?? uniqid('ai_new_')),
                    'type' => $type,
                    'app_alias' => $this->availableTypes[$type] ?? 'flow_relay',
                    'name' => $n['name'] ?? '',
                    'params' => $n['params'] ?? [],
                ];
            }

            $edges = [];
            foreach ($rawEdges as $e) {
                $edges[] = [
                    'from' => (string) ($e['from'] ?? ''),
                    'to' => (string) ($e['to'] ?? ''),
                    'label' => $e['label'] ?? '',
                    'code' => $e['code'] ?? '',
                ];
            }

            return ['success' => true, 'nodes' => $nodes, 'edges' => $edges];

        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'AI 调用异常：' . $e->getMessage()];
        }
    }

    // ──────────────────────────────────────────────
    //  AI 对话完善：基于当前拓扑重建整个工作流
    // ──────────────────────────────────────────────

    /**
     * 通过 AI 对话完善整个工作流
     *
     * 接收当前流程完整拓扑摘要 + 用户完善指令，调用 Aiproxy 返回全新完整拓扑，
     * 覆盖重建该 flow 的节点与连线（保留原 flow_id，不新建 Flow）。
     *
     * @param int    $flowId      待完善的流程ID（已校验归属）
     * @param int    $userId      用户ID
     * @param string $instruction 用户完善指令（如"增加一个邮件通知节点并优化流程顺序"）
     * @param array  $context     当前画布上下文 {nodes: [...], lines: [...]}
     * @return array {success: bool, flow_id: int|null, message: string, node_count: int}
     */
    public function refineFlow(int $flowId, int $userId, string $instruction, array $context): array
    {
        $flow = Flow::where('id', $flowId)->where('user_id', $userId)->first();
        if ($flow === null) {
            return ['success' => false, 'flow_id' => null, 'message' => '流程不存在', 'node_count' => 0];
        }

        $nodes = $context['nodes'] ?? [];
        $lines = $context['lines'] ?? [];

        // 按流程运行模式构建可用节点列表（须在 buildContextSummary 之前，后者依赖 availableTypes）
        $this->setAvailableNodeTypes((int) ($flow->run_mode ?? Flow::RUN_MODE_ONLINE));
        $summary = $this->buildContextSummary($nodes, $lines);

        // 记录一次 AI 对话
        $agent = FlowAgent::create([
            'user_id' => $userId,
            'flow_id' => $flowId,
            'user_prompt' => $instruction,
            'source' => FlowAgent::SOURCE_LLM,
            'status' => FlowAgent::STATUS_PENDING,
        ]);

        try {
            $llmResult = $this->parseRefine($summary, $instruction);
            if (!$llmResult['success']) {
                $agent->update(['status' => FlowAgent::STATUS_FAILED, 'error_message' => $llmResult['error']]);
                return ['success' => false, 'flow_id' => null, 'message' => 'AI 完善失败：' . $llmResult['error'], 'node_count' => 0];
            }

            $definition = $llmResult['definition'];

            $agent->update([
                'llm_response' => json_encode($llmResult['raw_response'], JSON_UNESCAPED_UNICODE),
                'parsed_definition' => json_encode($definition, JSON_UNESCAPED_UNICODE),
            ]);

            $count = $this->rebuildFlowNodes($flow, $definition);

            // 若 AI 返回了新的任务名/描述，一并更新
            if (!empty($definition['task_name'])) {
                $flow->name = mb_substr($definition['task_name'], 0, 100);
            }
            if (isset($definition['description'])) {
                $flow->description = mb_substr($definition['description'], 0, 500);
            }
            $flow->save();

            $agent->update(['status' => FlowAgent::STATUS_CREATED]);

            return [
                'success' => true,
                'flow_id' => $flow->id,
                'message' => 'AI 已完善工作流，共 ' . $count . ' 个节点',
                'node_count' => $count,
            ];
        } catch (\Throwable $e) {
            Log::error('TextToFlow refineFlow 异常', [
                'flow_id' => $flowId,
                'instruction' => $instruction,
                'error' => $e->getMessage(),
            ]);
            $agent->update(['status' => FlowAgent::STATUS_FAILED, 'error_message' => $e->getMessage()]);
            return ['success' => false, 'flow_id' => null, 'message' => '系统异常：' . $e->getMessage(), 'node_count' => 0];
        }
    }

    /**
     * 调用 Aiproxy，基于现有拓扑 + 用户指令生成全新完整拓扑
     */
    protected function parseRefine(string $summary, string $instruction): array
    {
        $systemPrompt = <<<'PROMPT'
你是一个 CmsPro Flow 工作流完善助手。
用户已有一个工作流，会用自然语言描述希望如何完善/优化它。你需要：
1. 理解用户的完善意图，并结合已有工作流
2. 输出**完整的**、完善后的工作流定义（不是差异，而是完整重建后的全部节点与连线）

可用的节点类型：
PROMPT;
        $systemPrompt .= $this->availableTypesPrompt . "\n";
        $systemPrompt .= <<<'PROMPT'

连线路由机制（重要）：
- 连线可以携带条件代码（PHP），代码返回 true 时走这条连线
- 连线无代码时作为默认路径（else），前面有代码的连线都不满足时走这条
- 当一个节点只有一条出边时，使用 relay 中继节点直接流转，无需也不应使用 code 节点
- 当一个节点有多条出边时，按顺序执行每条连线的代码，第一个返回 true 的连线被执行
- 代码中可用 $context（上下文）和 $result（当前节点执行结果）
- 示例：return $result['success'] === true; 或 return 1 > 2;

你**必须**输出严格合法的 JSON，格式如下：
{
    "task_name": "任务名称",
    "description": "任务描述（一句话）",
    "trigger": {"type": "manual|cron|webhook", "cron": "0 3 * * *"},
    "nodes": [
        {"idx": 1, "type": "start", "name": "开始", "params": {}},
        {"idx": 2, "type": "api", "name": "节点名", "params": {"url": "", "method": "GET", "params": ""}},
        {"idx": 3, "type": "end", "name": "结束", "params": {}}
    ],
    "edges": [
        {"from": 1, "to": 2, "label": "", "code": ""},
        {"from": 2, "to": 3, "label": "", "code": ""}
    ]
}

注意事项：
- 输出的是完善后的**完整**工作流，保留原工作流中仍需要的节点，新增/调整用户要求的部分
- nodes 必须包含 start 和 end 节点
- edges 必须连通所有节点，从 start 可达 end
- 需要条件分支时，从一个节点连多条边，每条边用 code 字段控制走向
- 无 code 的连线作为默认路径（else）
- 不要编造不存在的 API 地址或应用接口
- 参数尽量完整，缺失的用空字符串
- 所有 JSON 字段名使用双引号，不要包含任何注释或额外文本
PROMPT;

        $userPrompt = "现有工作流：\n{$summary}\n\n用户的完善要求：\n{$instruction}\n\n请输出完善后的完整工作流 JSON。";

        try {
            $response = $this->aiHttpClient()
                ->post(rtrim($this->aiBaseUrl, '/') . '/chat/completions', [
                    'model' => $this->aiModel,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.3,
                    'max_tokens' => 4096,
                ]);

            if (!$response->successful()) {
                return ['success' => false, 'error' => $this->formatUpstreamError($response)];
            }

            $json = $response->json();
            $content = $json['choices'][0]['message']['content'] ?? '';
            $content = preg_replace('/^```json\s*|\s*```$/i', '', trim($content));

            $definition = json_decode($content, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['success' => false, 'error' => 'AI 返回非合法 JSON：' . json_last_error_msg()];
            }

            if (empty($definition['nodes']) || empty($definition['edges'])) {
                return ['success' => false, 'error' => 'AI 返回缺少 nodes 或 edges 字段'];
            }

            return ['success' => true, 'definition' => $definition, 'raw_response' => $json];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'AI 调用异常：' . $e->getMessage()];
        }
    }

    /**
     * 用新的定义覆盖重建指定 flow 的节点与连线（保留 flow 本身）
     *
     * @return int 写入的业务节点数量（不含连线记录）
     */
    protected function rebuildFlowNodes(Flow $flow, array $definition): int
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($flow, $definition) {
            // 全量覆盖：删除该 flow 原有节点与连线记录，以及关联代码
            \App\Apps\CmsproFlow\Models\FlowCode::where('flow_id', $flow->id)->delete();
            FlowNode::where('flow_id', $flow->id)->delete();

            $nodeMap = [];      // idx => node_no
            $typeCounters = [];

            foreach ($definition['nodes'] as $nodeDef) {
                $idx = $nodeDef['idx'];
                $type = $nodeDef['type'];
                // 兜底：code 节点未提供有效代码时降级为 relay，避免产生空代码节点
                if ($type === 'code' && empty(trim((string)($nodeDef['params']['code'] ?? '')))) {
                    $type = 'relay';
                }
                $alias = $this->availableTypes[$type] ?? 'flow_relay';

                if (!isset($typeCounters[$type])) {
                    $typeCounters[$type] = 0;
                }
                $typeCounters[$type]++;

                if ($type === 'start') {
                    $nodeNo = 'start';
                } elseif ($type === 'end') {
                    $nodeNo = 'end';
                } else {
                    $nodeNo = $type . '_' . $typeCounters[$type];
                }

                FlowNode::create([
                    'flow_id' => $flow->id,
                    'node_no' => (string) $nodeNo,
                    'app_id' => 0,
                    'app_alias' => $alias,
                    'form_data' => $nodeDef['params'] ?? [],
                    'input_id' => '',
                    'output_id' => '',
                    'position_x' => $idx * 220,
                    'position_y' => 120,
                    'is_code' => 0,
                ]);

                $nodeMap[$idx] = (string) $nodeNo;
            }

            foreach ($definition['edges'] as $edgeDef) {
                $fromNo = $nodeMap[$edgeDef['from']] ?? null;
                $toNo = $nodeMap[$edgeDef['to']] ?? null;
                if ($fromNo === null || $toNo === null) {
                    continue;
                }

                $lineCode = $edgeDef['code'] ?? '';

                $lineNode = FlowNode::create([
                    'flow_id' => $flow->id,
                    'node_no' => FlowNode::LINE_NODE_NO,
                    'app_id' => 0,
                    'app_alias' => 'flow_line',
                    'form_data' => ['name' => $edgeDef['label'] ?? ''],
                    'input_id' => $fromNo,
                    'output_id' => $toNo,
                    'position_x' => 0,
                    'position_y' => 0,
                    'is_code' => !empty(trim($lineCode)) ? 1 : 0,
                ]);

                // 连线代码写入 FlowCode 表
                if (!empty(trim($lineCode))) {
                    \App\Apps\CmsproFlow\Models\FlowCode::create([
                        'flow_id' => $flow->id,
                        'node_id' => $lineNode->id,
                        'type' => \App\Apps\CmsproFlow\Models\FlowCode::TYPE_LINE,
                        'input_id' => $fromNo,
                        'output_id' => $toNo,
                        'content' => $lineCode,
                    ]);
                }
            }

            return count($definition['nodes']);
        });
    }

    // ──────────────────────────────────────────────
    //  Validator：校验流程可执行性
    // ──────────────────────────────────────────────

    /**
     * 校验生成的流程是否可在线执行
     *
     * @param int $flowId
     * @return array {valid: bool, issues: string[]}
     */
    public function validateFlow(int $flowId): array
    {
        $flow = Flow::find($flowId);
        if ($flow === null) {
            return ['valid' => false, 'issues' => ['流程不存在']];
        }

        $nodes = $flow->nodes()->orderBy('id')->get();
        $issues = [];

        $hasStart = false;
        $hasEnd = false;
        $realNodes = [];
        $lines = [];

        foreach ($nodes as $node) {
            if ($node->isLine()) {
                $lines[] = $node;
            } else {
                $realNodes[$node->node_no] = $node;
                if ($node->app_alias === 'flow_start') {
                    $hasStart = true;
                }
                if ($node->app_alias === 'flow_end') {
                    $hasEnd = true;
                }
            }
        }

        // 必须有 start 和 end
        if (!$hasStart) {
            $issues[] = '缺少开始节点';
        }
        if (!$hasEnd) {
            $issues[] = '缺少结束节点';
        }

        // 各节点 handler 可用性
        foreach ($realNodes as $node) {
            $alias = $node->app_alias;
            if (!in_array($alias, ['flow_start', 'flow_end'], true)) {
                if (!$this->registry->hasHandler($alias)) {
                    $issues[] = "节点 {$node->node_no}({$alias}) 无在线执行处理器，桌面端可执行";
                }
            }
        }

        // 连通性：从 start 出发 BFS 能否到 end
        if ($hasStart && $hasEnd && !empty($lines)) {
            $adjacency = [];
            foreach ($lines as $line) {
                $from = $line->input_id;
                $to = $line->output_id;
                if (!isset($adjacency[$from])) {
                    $adjacency[$from] = [];
                }
                $adjacency[$from][] = $to;
            }

            $visited = [];
            $queue = ['start'];
            while (!empty($queue)) {
                $current = array_shift($queue);
                if (isset($visited[$current])) {
                    continue;
                }
                $visited[$current] = true;
                if (isset($adjacency[$current])) {
                    foreach ($adjacency[$current] as $next) {
                        if (!isset($visited[$next])) {
                            $queue[] = $next;
                        }
                    }
                }
            }

            // BFS 后检查 end 是否可达
            $endReachable = false;
            foreach ($realNodes as $node) {
                if ($node->app_alias === 'flow_end' && isset($visited[$node->node_no])) {
                    $endReachable = true;
                    break;
                }
            }

            if (!$endReachable) {
                $issues[] = '开始节点无法到达结束节点，请检查连线';
            }
        }

        return [
            'valid' => empty($issues),
            'issues' => $issues,
        ];
    }

    // ──────────────────────────────────────────────
    //  阶段2：模板匹配
    // ──────────────────────────────────────────────

    /**
     * 匹配最佳模板（基于关键词 + 语义）
     */
    protected function matchTemplate(string $prompt): ?FlowTemplate
    {
        $templates = FlowTemplate::where('status', 1)->orderBy('sort')->get();

        if ($templates->isEmpty()) {
            return null;
        }

        $bestScore = 0;
        /** @var FlowTemplate|null $bestMatch */
        $bestMatch = null;

        foreach ($templates as $template) {
            $score = $this->calculateMatchScore($prompt, $template);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $template;
            }
        }

        // 分数 > 0.5 才算匹配成功
        return $bestScore > 0.5 ? $bestMatch : null;
    }

    /**
     * 计算用户输入与模板的匹配分数
     */
    protected function calculateMatchScore(string $prompt, FlowTemplate $template): float
    {
        $score = 0.0;
        $prompt = mb_strtolower($prompt);

        // 基于分类的关键词加权
        switch ($template->category) {
            case FlowTemplate::CATEGORY_CRON:
                if (preg_match('/每天|定时|凌晨|定期|自动|每隔|每(周|月|年)/u', $prompt)) {
                    $score += 0.4;
                }
                if (preg_match('/采集|抓取|爬取|监控|检查/u', $prompt)) {
                    $score += 0.3;
                }
                break;
            case FlowTemplate::CATEGORY_AI:
                if (preg_match('/分析|摘要|总结|翻译|生成|写|创作|分类|标签/u', $prompt)) {
                    $score += 0.4;
                }
                break;
            case FlowTemplate::CATEGORY_NOTICE:
                if (preg_match('/通知|提醒|发送|邮件|短信|推送|报警/u', $prompt)) {
                    $score += 0.4;
                }
                break;
            case FlowTemplate::CATEGORY_WEBHOOK:
                if (preg_match('/接口|接收|回调|webhook|hook/u', $prompt)) {
                    $score += 0.4;
                }
                break;
            default:
                // common 类模板默认低分
                $score += 0.1;
                break;
        }

        // 名称/别名匹配：完整命中加分
        $name = mb_strtolower($template->name);
        $alias = mb_strtolower($template->alias);
        if (mb_strpos($prompt, $name) !== false || mb_strpos($prompt, $alias) !== false) {
            $score += 0.5;
        }

        // 描述匹配
        if (!empty($template->description)) {
            $desc = mb_strtolower($template->description);
            $keywordCount = 0;
            $words = preg_split('/[\s,，、]+/u', $desc);
            foreach ($words as $word) {
                $word = trim($word);
                if (mb_strlen($word) > 1 && mb_strpos($prompt, $word) !== false) {
                    $keywordCount++;
                }
            }
            $score += min($keywordCount * 0.1, 0.3);
        }

        return min($score, 1.0);
    }

    /**
     * 基于模板创建工作流
     */
    protected function buildFromTemplate(FlowTemplate $template, string $prompt, int $userId, FlowAgent $agent): array
    {
        $definition = $template->getFlowDefinition();
        if ($definition === null) {
            return ['success' => false, 'flow_id' => null, 'message' => '模板定义解析失败', 'agent_id' => $agent->id];
        }

        $agent->update([
            'template_id' => $template->id,
            'source' => FlowAgent::SOURCE_TEMPLATE,
        ]);

        // 参数提取：调用 LLM 从用户输入中提取参数
        $params = $this->extractParams($prompt, $template);
        if (isset($params['name']) && !empty($params['name'])) {
            $definition['task_name'] = $params['name'];
        }

        // 注入参数到节点 formData
        if (!empty($params)) {
            foreach ($definition['nodes'] as &$nodeDef) {
                $paramsConfig = $template->getParamsSchema() ?? [];
                foreach ($paramsConfig as $param) {
                    $paramKey = $param['target'] ?? '';
                    $paramValue = $params[$param['name'] ?? ''] ?? null;
                    if (!empty($paramKey) && $paramValue !== null) {
                        $nodeDef['params'][$paramKey] = $paramValue;
                    }
                }
            }
        }

        $llmResponse = json_encode(['template_id' => $template->id, 'template_name' => $template->name, 'extracted_params' => $params], JSON_UNESCAPED_UNICODE);

        $agent->update([
            'llm_response' => $llmResponse,
            'parsed_definition' => json_encode($definition, JSON_UNESCAPED_UNICODE),
        ]);

        return $this->buildFlow($definition, $prompt, $userId, $agent);
    }

    /**
     * 提取模板参数（调用 LLM 或规则）
     */
    protected function extractParams(string $prompt, FlowTemplate $template): array
    {
        $schema = $template->getParamsSchema();
        if (empty($schema)) {
            return [];
        }

        // 构建提示词让 LLM 提取参数
        $schemaJson = json_encode($schema, JSON_UNESCAPED_UNICODE);
        $extractPrompt = <<<PROMPT
从用户输入中提取工作流参数。

用户输入：{$prompt}

参数定义（JSON Schema）：
{$schemaJson}

输出 JSON 格式，只包含提取到的参数，缺失的用 null。
不要包含任何额外文本。
PROMPT;

        try {
            $response = $this->aiHttpClient()
                ->timeout(15)
                ->post(rtrim($this->aiBaseUrl, '/') . '/chat/completions', [
                    'model' => $this->aiModel,
                    'messages' => [
                        ['role' => 'system', 'content' => '你是一个参数提取助手，从用户输入中提取结构化参数。输出严格合法的 JSON。'],
                        ['role' => 'user', 'content' => $extractPrompt],
                    ],
                    'temperature' => 0.1,
                    'max_tokens' => 1024,
                ]);

            if ($response->successful()) {
                $json = $response->json();
                $content = $json['choices'][0]['message']['content'] ?? '';
                $content = preg_replace('/^```json\s*|\s*```$/i', '', trim($content));
                $params = json_decode($content, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($params)) {
                    return $params;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('TextToFlow 参数提取失败', ['error' => $e->getMessage()]);
        }

        return ['name' => $template->name];
    }
}
