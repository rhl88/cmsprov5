<?php

namespace App\Apps\CmsproDeepseek2api\Services;

use App\Models\ConfigItem;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

/**
 * DeepSeek 网页版 API 调用封装
 *
 * 将 DeepSeek 网页版内部 API 包装为兼容 OpenAI 格式的响应。
 *
 * 关键接口（基于官方前端 JS 反向分析）：
 *  - 创建会话：POST /api/v0/chat_session/create，body={}
 *    返回 data.biz_data.chat_session.id
 *  - 发送消息：POST /api/v0/chat/completion
 *    真实请求体字段：chat_session_id / parent_message_id / model_type /
 *                    prompt / ref_file_ids / thinking_enabled / search_enabled /
 *                    action / preempt
 *    （不使用 OpenAI 的 messages/model 字段）
 */
class DeepSeekService
{
    protected string $baseUrl;
    protected string $chatEndpoint;
    protected string $chatSessionCreateEndpoint;
    protected string $modelsEndpoint;
    protected string $powChallengeEndpoint;
    protected int $timeout;

    /**
     * PoW 求解器与 WASM 文件路径
     */
    protected string $powSolverPath;
    protected string $wasmPath;
    protected SessionManager $sessionManager;

    /**
     * 流式解析过程中当前 APPEND 的路径上下文
     *
     * DeepSeek SSE 使用 JSON-Patch 风格：
     *  - {"p":"response/content","o":"APPEND","v":"你好"} 设置当前路径
     *  - {"v":"！"} 续接上一条 APPEND，沿用同一路径
     */
    protected ?string $currentStreamPath = null;

    /**
     * 上一条 event: 行的事件名
     *
     * DeepSeek 通过 `event: title` 后跟 `data:` 下发会话标题，
     * 需要在解析 data 行时消费此上下文。
     */
    protected ?string $lastEvent = null;

    /**
     * 模型映射表
     *
     * OpenAI 兼容名称 -> DeepSeek 内部 model_type
     *
     * 字段说明：
     *  - model_type: DeepSeek 接口的 model_type 字段值
     *    （DeepSeek 真实可选值：DEFAULT / default / expert / vision）
     *  - thinking_enabled: 是否启用思考模式
     */
    protected const MODEL_REGISTRY = [
        'deepseek-chat' => [
            'model_type' => 'default',
            'thinking_enabled' => false,
            'description' => 'DeepSeek-V3（通用对话 / 代码标准版，快速输出）',
        ],
        'deepseek-reasoner' => [
            'model_type' => 'expert',
            'thinking_enabled' => true,
            'description' => 'DeepSeek-R1（深度推理思考版，复杂代码专用）',
        ],
        'deepseek-v3' => [
            'model_type' => 'default',
            'thinking_enabled' => false,
            'description' => '和 deepseek-chat 是同一个底座，仅调用模式区分',
        ],
        'deepseek-r1' => [
            'model_type' => 'expert',
            'thinking_enabled' => true,
            'description' => '纯 R1 推理模型（同 reasoner，接口别名）',
        ],
        'deepseek-vision' => [
            'model_type' => 'vision',
            'thinking_enabled' => false,
            'description' => '图像识图模型，不适合纯编程',
        ],
    ];

    public function __construct()
    {
        $this->baseUrl = config('apps.cmspro.deepseek2api.base_url', 'https://chat.deepseek.com');
        $this->chatEndpoint = config('apps.cmspro.deepseek2api.chat_endpoint', '/api/v0/chat/completion');
        $this->chatSessionCreateEndpoint = config('apps.cmspro.deepseek2api.chat_session_create_endpoint', '/api/v0/chat_session/create');
        $this->modelsEndpoint = config('apps.cmspro.deepseek2api.models_endpoint', '/api/v0/models');
        $this->powChallengeEndpoint = config('apps.cmspro.deepseek2api.pow_challenge_endpoint', '/api/v0/chat/create_pow_challenge');
        $this->timeout = (int) $this->getConfig('timeout', 60);

        // PoW 求解器与 WASM 文件位于应用 Support 目录
        $appDir = dirname(__DIR__);
        $this->powSolverPath = $appDir . DIRECTORY_SEPARATOR . 'Support' . DIRECTORY_SEPARATOR . 'pow_solver.py';
        $this->wasmPath = $appDir . DIRECTORY_SEPARATOR . 'Support' . DIRECTORY_SEPARATOR . 'sha3_wasm_bg.wasm';
        $this->sessionManager = new SessionManager((int) $this->getConfig('session_ttl_minutes', 120));
    }

    /**
     * 确保有有效 userToken
     */
    public function ensureValidToken(LoginManager $loginManager, TokenManager $tokenManager): string
    {
        return $tokenManager->getValidToken($loginManager);
    }

    /**
     * 非流式对话 — 调用 DeepSeek 内部 API，转换为 OpenAI 格式
     */
    public function chatCompletions(array $params, string $userToken, string $clientIp = ''): array
    {
        $modelInfo = $this->getModelInfo($params['model']);
        if (!$modelInfo) {
            throw new \RuntimeException('模型不支持: ' . $params['model']);
        }

        $client = $this->createClient($userToken);

        $context = $this->prepareConversationContext($params, $modelInfo, $client, $clientIp);
        $sessionId = $context['session_id'];
        $requestBody = $context['request_body'];

        // 获取 PoW 挑战并求解（DeepSeek 要求 /api/v0/chat/completion 必须携带 X-Ds-Pow-Response）
        $powHeader = $this->solvePoWChallenge($client);
        $requestHeaders = ['X-Ds-Pow-Response' => $powHeader];

        $url = $this->baseUrl . $this->chatEndpoint;

        Log::info('DeepSeek2API 非流式请求', [
            'url' => $url,
            'model' => $params['model'],
            'model_type' => $modelInfo['model_type'],
            'session_id' => $sessionId,
            'thinking_enabled' => $modelInfo['thinking_enabled'],
            'has_pow' => !empty($powHeader),
        ]);

        try {
            // 始终以流式方式读取，避免 SSE 长连接阻塞 getContents()
            $requestBody['stream'] = true;
            $response = $client->post($url, [
                'json' => $requestBody,
                'stream' => true,
                'headers' => $requestHeaders,
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                $errorBody = $this->safeReadBody($response);
                throw $this->buildHttpException($statusCode, $errorBody);
            }

            $fullContent = '';
            $usage = null;
            $finishReason = 'stop';
            $responseId = 'chatcmpl-' . time();
            $responseMessageId = null;
            $title = null;

            // 流式读取完整内容与 usage
            $this->currentStreamPath = null;
            $this->lastEvent = null;
            foreach ($this->readStreamLines($response->getBody()) as $line) {
                $parsed = $this->parseStreamLine($line);
                if ($parsed === null) {
                    continue;
                }

                if (!empty($parsed['content'])) {
                    $fullContent .= $parsed['content'];
                }
                if (!empty($parsed['usage'])) {
                    $usage = $parsed['usage'];
                }
                if (!empty($parsed['finish_reason'])) {
                    $finishReason = $parsed['finish_reason'];
                }
                // response_message_id 仅在首次提取到非空值时写入，避免后续 null 覆盖
                if ($responseMessageId === null && isset($parsed['response_message_id']) && $parsed['response_message_id'] !== null) {
                    $responseMessageId = $parsed['response_message_id'];
                }
                if ($title === null && isset($parsed['title']) && is_string($parsed['title']) && $parsed['title'] !== '') {
                    $title = $parsed['title'];
                }
            }

            $this->storeResponseContextSafely(
                $params['messages'] ?? [],
                $fullContent,
                $params['model'],
                $clientIp,
                $sessionId,
                $responseMessageId,
                $title
            );

            Log::info('DeepSeek2API 响应完成', [
                'content_length' => strlen($fullContent),
                'has_usage' => !empty($usage),
            ]);

            return [
                'id' => $responseId,
                'object' => 'chat.completion',
                'created' => time(),
                'model' => $params['model'],
                'choices' => [
                    [
                        'message' => [
                            'role' => 'assistant',
                            'content' => $fullContent,
                        ],
                        'finish_reason' => $finishReason,
                        'index' => 0,
                    ],
                ],
                'usage' => $usage ?? $this->estimateUsage($params, $fullContent),
            ];
        } catch (RequestException $e) {
            Log::error('DeepSeek2API 请求异常', [
                'error' => $e->getMessage(),
                'status' => $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0,
            ]);
            throw $this->buildHttpException(
                $e->hasResponse() ? $e->getResponse()->getStatusCode() : 502,
                $e->hasResponse() ? $this->safeReadBody($e->getResponse()) : $e->getMessage()
            );
        } catch (\Throwable $e) {
            Log::error('DeepSeek2API 调用失败', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 流式对话 — 逐行转发为 OpenAI SSE 格式
     *
     * @return \Generator<string>
     */
    public function chatCompletionsStream(
        array $params,
        string $userToken,
        string $responseId = null,
        string $clientIp = ''
    ): \Generator {
        $modelInfo = $this->getModelInfo($params['model']);
        if (!$modelInfo) {
            throw new \RuntimeException('模型不支持: ' . $params['model']);
        }

        $client = $this->createClient($userToken);
        $responseId = $responseId ?? 'chatcmpl-' . time();
        $model = $params['model'];

        // 创建会话前发送 keep-alive（SSE 注释行，客户端忽略，避免空 delta 被误解）
        yield ": keep-alive\n\n";
        $context = $this->prepareConversationContext($params, $modelInfo, $client, $clientIp);
        $sessionId = $context['session_id'];
        $requestBody = $context['request_body'];
        $requestBody['stream'] = true;

        // PoW 求解前发送 keep-alive
        yield ": keep-alive\n\n";
        $powHeader = $this->solvePoWChallenge($client);

        $url = $this->baseUrl . $this->chatEndpoint;

        // 请求上游前发送 keep-alive
        yield ": keep-alive\n\n";

        Log::info('DeepSeek2API 流式请求', [
            'url' => $url,
            'model' => $model,
            'session_id' => $sessionId,
            'thinking_enabled' => $modelInfo['thinking_enabled'],
            'has_pow' => !empty($powHeader),
            'is_continuation' => !empty($context['is_continuation']),
            'parent_message_id' => $context['parent_message_id'] ?? null,
            'message_count' => count($params['messages'] ?? []),
        ]);

        $usage = null;
        $finishReason = null;
        $fullContent = '';
        $responseMessageId = null;
        $title = null;
        $this->currentStreamPath = null;
        $this->lastEvent = null;

        $isContinuation = !empty($context['is_continuation']);
        $parentMessageId = $context['parent_message_id'] ?? null;

        // try-finally 保证 store 调用一定执行：
        // 即便客户端提前断开或上游返回非 200 导致 generator 未被完整迭代，
        // finally 仍会触发，避免会话映射漏写。
        try {
            $response = $client->post($url, [
                'json' => $requestBody,
                'stream' => true,
                'headers' => ['X-Ds-Pow-Response' => $powHeader],
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                $errorBody = $this->safeReadBody($response);
                Log::error('DeepSeek2API 上游返回非 200', [
                    'status' => $statusCode,
                    'session_id' => $sessionId,
                    'is_continuation' => $isContinuation,
                    'parent_message_id' => $parentMessageId,
                    'body' => substr($errorBody, 0, 1000),
                ]);
                throw $this->buildHttpException($statusCode, $errorBody);
            }

            foreach ($this->readStreamLines($response->getBody()) as $line) {
                $parsed = $this->parseStreamLine($line);
                if ($parsed === null) {
                    continue;
                }

                if (!empty($parsed['content'])) {
                    $fullContent .= $parsed['content'];
                    yield 'data: ' . json_encode([
                        'id' => $responseId,
                        'object' => 'chat.completion.chunk',
                        'created' => time(),
                        'model' => $model,
                        'choices' => [[
                            'delta' => ['content' => $parsed['content']],
                            'finish_reason' => null,
                            'index' => 0,
                        ]],
                    ]) . "\n\n";
                }

                if (!empty($parsed['usage'])) {
                    $usage = $parsed['usage'];
                }
                if (!empty($parsed['finish_reason'])) {
                    $finishReason = $parsed['finish_reason'];
                }
                // response_message_id 仅在首次提取到非空值时写入，避免后续 null 覆盖
                if ($responseMessageId === null && isset($parsed['response_message_id']) && $parsed['response_message_id'] !== null) {
                    $responseMessageId = $parsed['response_message_id'];
                }
                if ($title === null && isset($parsed['title']) && is_string($parsed['title']) && $parsed['title'] !== '') {
                    $title = $parsed['title'];
                }
            }

            // 最终块：携带 finish_reason 和 usage
            // 注意：delta 必须是对象（new \stdClass()），不能用 []（会被编码成 JSON 数组而非对象）
            $finalChunk = [
                'id' => $responseId,
                'object' => 'chat.completion.chunk',
                'created' => time(),
                'model' => $model,
                'choices' => [[
                    'delta' => new \stdClass(),
                    'finish_reason' => $finishReason ?? 'stop',
                    'index' => 0,
                ]],
            ];
            if ($usage) {
                $finalChunk['usage'] = $usage;
            }
            yield 'data: ' . json_encode($finalChunk) . "\n\n";
            yield 'data: [DONE]' . "\n\n";
        } catch (RequestException $e) {
            // Guzzle 默认 http_errors=true，4xx/5xx 会抛 RequestException
            // 记录上游响应体，便于诊断 422 等错误的根因
            $resp = $e->hasResponse() ? $e->getResponse() : null;
            Log::error('DeepSeek2API 上游请求异常', [
                'error' => $e->getMessage(),
                'status' => $resp ? $resp->getStatusCode() : 0,
                'session_id' => $sessionId,
                'is_continuation' => $isContinuation,
                'parent_message_id' => $parentMessageId,
                'body' => $resp ? substr($this->safeReadBody($resp), 0, 1000) : '',
            ]);
            throw $e;
        } finally {
            Log::info('DeepSeek2API 准备写入会话映射', [
                'session_id' => $sessionId,
                'content_length' => strlen($fullContent),
                'response_message_id' => $responseMessageId,
                'has_title' => $title !== null,
            ]);

            $this->storeResponseContextSafely(
                $params['messages'] ?? [],
                $fullContent,
                $model,
                $clientIp,
                $sessionId,
                $responseMessageId,
                $title
            );
        }
    }

    /**
     * 获取模型列表 — 优先远程拉取，失败则回退本地映射
     */
    public function getModels(string $userToken): array
    {
        try {
            $client = $this->createClient($userToken);
            $response = $client->get($this->baseUrl . $this->modelsEndpoint);

            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException('HTTP ' . $response->getStatusCode());
            }

            $data = json_decode($response->getBody()->getContents(), true);
            $models = [];

            // 兼容多种响应字段：models / data，且必须是数组才能遍历
            $list = $data['models'] ?? $data['data'] ?? [];
            if (!is_array($list)) {
                $list = [];
            }
            foreach ($list as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $id = $m['id'] ?? $m['name'] ?? null;
                if (!$id) {
                    continue;
                }
                $models[] = [
                    'id' => $id,
                    'name' => $m['name'] ?? $id,
                    'type' => $m['type'] ?? 'chat',
                    'description' => $m['description'] ?? '',
                ];
            }

            // 远端返回为空时回退本地
            return !empty($models) ? $models : $this->getLocalModels();
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 获取模型列表失败，使用本地映射', ['error' => $e->getMessage()]);
            return $this->getLocalModels();
        }
    }

    /**
     * 本地模型列表
     */
    public function getLocalModels(): array
    {
        $models = [];
        foreach (self::MODEL_REGISTRY as $name => $info) {
            $models[] = [
                'id' => $name,
                'name' => $name,
                'type' => $info['model_type'],
                'description' => $info['description'] ?? '',
            ];
        }
        return $models;
    }

    /**
     * 删除上游 DeepSeek 会话
     *
     * 上游接口：POST /api/v0/chat_session/delete，body 为 {"chat_session_id": "..."}
     * 删除成功时返回 ["code" => 0, "data" => ["biz_code" => 0, ...]]。
     *
     * @return array{success: bool, message: string} 上游删除结果
     */
    public function deleteChatSession(string $userToken, string $chatSessionId): array
    {
        $client = $this->createClient($userToken);
        $url = $this->baseUrl . '/api/v0/chat_session/delete';

        try {
            $response = $client->post($url, [
                'json' => ['chat_session_id' => $chatSessionId],
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (!is_array($data)) {
                Log::error('DeepSeek2API 删除会话失败：响应非 JSON', [
                    'chat_session_id' => $chatSessionId,
                    'body' => substr($body, 0, 500),
                ]);
                return ['success' => false, 'message' => '上游响应非 JSON 格式'];
            }

            $code = $data['code'] ?? null;
            $bizCode = $data['data']['biz_code'] ?? $data['biz_code'] ?? null;
            $bizMsg = $data['data']['biz_msg'] ?? $data['biz_msg'] ?? $data['msg'] ?? '';

            if ((string) $code === '0' && (string) $bizCode === '0') {
                Log::info('DeepSeek2API 删除会话成功', ['chat_session_id' => $chatSessionId]);
                return ['success' => true, 'message' => '上游会话已删除'];
            }

            Log::error('DeepSeek2API 删除会话业务失败', [
                'chat_session_id' => $chatSessionId,
                'code' => $code,
                'biz_code' => $bizCode,
                'biz_msg' => $bizMsg,
                'body' => substr($body, 0, 500),
            ]);
            return ['success' => false, 'message' => $bizMsg !== '' ? $bizMsg : '上游删除失败 (code=' . $code . ', biz_code=' . $bizCode . ')'];
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $errBody = $e->hasResponse() ? $this->safeReadBody($e->getResponse()) : $e->getMessage();
            Log::error('DeepSeek2API 删除会话请求失败', [
                'chat_session_id' => $chatSessionId,
                'status' => $statusCode,
                'body' => substr($errBody, 0, 500),
            ]);
            return ['success' => false, 'message' => '上游删除请求失败：HTTP ' . $statusCode];
        } catch (\Throwable $e) {
            Log::error('DeepSeek2API 删除会话异常', [
                'chat_session_id' => $chatSessionId,
                'error' => $e->getMessage(),
            ]);
            return ['success' => false, 'message' => '删除异常：' . $e->getMessage()];
        }
    }

    /**
     * 创建聊天会话
     *
     * DeepSeek 接口要求先创建会话获取 chat_session_id，再调用 /api/v0/chat/completion。
     * 返回值位于 data.biz_data.id。
     */
    protected function createChatSession(Client $client): string
    {
        $url = $this->baseUrl . $this->chatSessionCreateEndpoint;

        try {
            $response = $client->post($url, [
                'json' => new \stdClass(), // 空对象 {} 作为 body
            ]);

            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);

            if (!is_array($data)) {
                Log::error('DeepSeek2API 创建会话失败：响应非 JSON', [
                    'body' => substr($body, 0, 500),
                ]);
                throw new \RuntimeException('创建会话失败：响应非 JSON 格式', 502);
            }

            // session_id 真实路径：data.biz_data.id（直接在 biz_data 下）
            // 兼容多种可能的字段命名
            $sessionId = $data['data']['biz_data']['id']
                ?? $data['data']['biz_data']['chat_session']['id']
                ?? $data['data']['biz_data']['session']['id']
                ?? $data['data']['chat_session']['id']
                ?? $data['data']['session']['id']
                ?? $data['chat_session_id']
                ?? $data['id']
                ?? null;

            if (!$sessionId) {
                // 业务错误检查：biz_code 非 0 表示失败
                $bizCode = $data['data']['biz_code'] ?? $data['biz_code'] ?? null;
                $bizMsg = $data['data']['biz_msg'] ?? $data['biz_msg'] ?? '';
                if ($bizCode !== null && (int) $bizCode !== 0) {
                    Log::error('DeepSeek2API 创建会话业务失败', [
                        'biz_code' => $bizCode,
                        'biz_msg' => $bizMsg,
                        'body' => substr($body, 0, 500),
                    ]);
                    throw new \RuntimeException('创建会话失败：' . $bizMsg . ' (code=' . $bizCode . ')', 502);
                }

                Log::error('DeepSeek2API 创建会话失败：响应中未找到 session_id', [
                    'body' => substr($body, 0, 500),
                    'data_keys' => array_keys($data),
                    'biz_data_keys' => is_array($data['data']['biz_data'] ?? null) ? array_keys($data['data']['biz_data']) : null,
                ]);
                throw new \RuntimeException('创建会话失败：响应中未找到 session_id', 502);
            }

            Log::info('DeepSeek2API 创建会话成功', ['session_id' => $sessionId]);
            return $sessionId;
        } catch (RequestException $e) {
            $statusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0;
            $errBody = $e->hasResponse() ? $this->safeReadBody($e->getResponse()) : $e->getMessage();
            Log::error('DeepSeek2API 创建会话请求失败', [
                'status' => $statusCode,
                'body' => substr($errBody, 0, 500),
            ]);
            throw new \RuntimeException('创建会话失败：HTTP ' . $statusCode, $statusCode ?: 502);
        }
    }

    /**
     * 获取并求解 PoW 挑战，返回 X-Ds-Pow-Response header 值
     *
     * DeepSeek 在 /api/v0/chat/completion 接口强制要求 X-Ds-Pow-Response header，
     * 缺失会返回 403 MISSING_HEADER。流程：
     *  1. POST /api/v0/chat/create_pow_challenge 获取挑战参数
     *  2. 调用 Python pow_solver.py（wasmtime + 官方 WASM）求解 answer
     *  3. 将 {algorithm, challenge, salt, answer, signature, target_path} JSON base64 编码
     *
     * @return string base64 编码的 X-Ds-Pow-Response 值
     * @throws \RuntimeException 当挑战获取或求解失败时
     */
    protected function solvePoWChallenge(Client $client): string
    {
        $url = $this->baseUrl . $this->powChallengeEndpoint;
        $targetPath = $this->chatEndpoint; // /api/v0/chat/completion

        // Step 1: 获取 PoW 挑战
        try {
            $response = $client->post($url, [
                'json' => ['target_path' => $targetPath],
            ]);
            $body = $response->getBody()->getContents();
            $data = json_decode($body, true);
        } catch (RequestException $e) {
            $errBody = $e->hasResponse() ? $this->safeReadBody($e->getResponse()) : $e->getMessage();
            Log::error('DeepSeek2API 获取 PoW 挑战失败', [
                'status' => $e->hasResponse() ? $e->getResponse()->getStatusCode() : 0,
                'body' => substr($errBody, 0, 500),
            ]);
            throw new \RuntimeException('获取 PoW 挑战失败', 502);
        }

        if (!is_array($data)) {
            throw new \RuntimeException('PoW 挑战响应非 JSON 格式', 502);
        }

        // 挑战参数路径：data.biz_data.challenge
        $challenge = $data['data']['biz_data']['challenge'] ?? null;
        if (!is_array($challenge) || empty($challenge['challenge']) || empty($challenge['algorithm'])) {
            Log::error('DeepSeek2API PoW 挑战响应缺少必要字段', [
                'body' => substr($body, 0, 500),
            ]);
            throw new \RuntimeException('PoW 挑战响应缺少必要字段', 502);
        }

        // Step 2: 调用 Python WASM 求解器
        $answer = $this->invokePythonPowSolver($challenge);
        Log::info('DeepSeek2API PoW 求解成功', [
            'answer' => $answer,
            'algorithm' => $challenge['algorithm'],
            'difficulty' => $challenge['difficulty'] ?? null,
        ]);

        // Step 3: 构造 base64 编码的 X-Ds-Pow-Response
        $powResponse = [
            'algorithm' => $challenge['algorithm'],
            'challenge' => $challenge['challenge'],
            'salt' => $challenge['salt'],
            'answer' => $answer,
            'signature' => $challenge['signature'],
            'target_path' => $targetPath,
        ];

        return base64_encode(json_encode($powResponse, JSON_UNESCAPED_UNICODE));
    }

    /**
     * 解析 Python 可执行文件路径
     *
     * 优先级：
     *  1. 配置项 python_path（DEEPSEEK2API_PYTHON_PATH）
     *  2. 系统 PATH 中的 python 命令
     *
     * @return string Python 可执行文件的完整路径
     * @throws \RuntimeException 当无法找到 Python 时
     */
    protected function resolvePythonPath(): string
    {
        // 优先级 1: 数据库配置项（后台页面保存的 python_path）
        try {
            $dbPath = $this->getConfig('python_path', '');
            if ($dbPath !== '' && file_exists($dbPath)) {
                Log::info('DeepSeek2API 使用数据库配置的 Python 路径', ['path' => $dbPath]);
                return $dbPath;
            }
        } catch (\Throwable $e) {
            // 数据库不可用时忽略，继续检查后续优先级
        }

        // 优先级 2: 配置文件 / .env 中的 DEEPSEEK2API_PYTHON_PATH
        $configPath = config('apps.cmspro.deepseek2api.python_path', '');
        if ($configPath !== '' && file_exists($configPath)) {
            Log::info('DeepSeek2API 使用 .env 配置的 Python 路径', ['path' => $configPath]);
            return $configPath;
        }

        // 优先级 3: 尝试从 PATH 中定位 python 可执行文件
        $candidates = ['python3', 'python'];

        // Windows 特有：Python Launcher
        if (DIRECTORY_SEPARATOR === '\\') {
            array_push($candidates, 'py');
        }

        $isWindows = DIRECTORY_SEPARATOR === '\\';
        $findCmd = $isWindows ? 'where' : 'which';
        $nullRedirect = $isWindows ? '2>NUL' : '2>/dev/null';

        foreach ($candidates as $cmd) {
            $output = trim(shell_exec("$findCmd $cmd $nullRedirect") ?? '');
            if ($output !== '') {
                $lines = explode(PHP_EOL, $output);
                $firstPath = trim($lines[0]);
                if (is_file($firstPath)) {
                    Log::info('DeepSeek2API 自动检测到 Python 路径', ['path' => $firstPath]);
                    return $firstPath;
                }
            }
        }

        // 优先级 4: 常见安装路径
        $commonPaths = $isWindows ? [] : [
            '/usr/bin/python3',
            '/usr/local/bin/python3',
            '/usr/bin/python',
            '/usr/local/bin/python',
        ];

        if ($isWindows) {
            $home = getenv('USERPROFILE') ?: 'C:\\Users\\Administrator';
            $commonPaths = [
                $home . '\\AppData\\Local\\Programs\\Python\\Python312\\python.exe',
                $home . '\\AppData\\Local\\Programs\\Python\\Python311\\python.exe',
                $home . '\\AppData\\Local\\Programs\\Python\\Python310\\python.exe',
                'C:\\Python312\\python.exe',
                'C:\\Python311\\python.exe',
                'C:\\Python310\\python.exe',
            ];
        }

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                Log::info('DeepSeek2API 从常见路径检测到 Python', ['path' => $path]);
                return $path;
            }
        }

        throw new \RuntimeException(
            '无法找到 Python 可执行文件。请安装 Python 3.8+ 或在 .env 中设置 DEEPSEEK2API_PYTHON_PATH',
            500
        );
    }

    /**
     * 通过 proc_open 调用 Python pow_solver.py 求解 PoW
     *
     * Python 脚本通过 wasmtime 加载官方 sha3_wasm_bg.wasm，调用 wasm_solve 计算 answer。
     *
     * @throws \RuntimeException 当 Python 不可用、求解失败或返回无效结果时
     */
    protected function invokePythonPowSolver(array $challenge): int
    {
        if (!file_exists($this->powSolverPath)) {
            throw new \RuntimeException('PoW 求解器脚本不存在: ' . $this->powSolverPath, 500);
        }
        if (!file_exists($this->wasmPath)) {
            throw new \RuntimeException('WASM 文件不存在: ' . $this->wasmPath, 500);
        }

        $input = json_encode($challenge, JSON_UNESCAPED_UNICODE);

        // 获取 Python 可执行文件路径
        $pythonPath = $this->resolvePythonPath();

        $cmd = sprintf('%s %s', escapeshellarg($pythonPath), escapeshellarg($this->powSolverPath));

        // 继承当前环境变量，确保 PATH 等关键变量被传递
        $envVars = $_SERVER;
        // 确保 Python 安装路径在 PATH 中（Windows 下 proc_open 可能不继承用户 PATH）
        $pythonDir = dirname($pythonPath);
        $pathVar = $envVars['PATH'] ?? getenv('PATH');
        if ($pathVar && stripos($pathVar, $pythonDir) === false) {
            $envVars['PATH'] = $pythonDir . PATH_SEPARATOR . $pathVar;
        }

        $descriptors = [
            0 => ['pipe', 'r'], // stdin
            1 => ['pipe', 'w'], // stdout
            2 => ['pipe', 'w'], // stderr
        ];

        $process = @proc_open($cmd, $descriptors, $pipes, null, $envVars);
        if (!is_resource($process)) {
            throw new \RuntimeException('启动 Python PoW 求解器失败', 500);
        }

        fwrite($pipes[0], $input);
        fclose($pipes[0]);

        $stdout = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            Log::error('DeepSeek2API Python PoW 求解器退出码非 0', [
                'exit_code' => $exitCode,
                'stderr' => substr($stderr, 0, 1000),
                'stdout' => substr($stdout, 0, 500),
            ]);
            throw new \RuntimeException('PoW 求解器执行失败: ' . trim($stderr), 500);
        }

        $result = json_decode($stdout, true);
        if (!is_array($result) || empty($result['success']) || !isset($result['answer'])) {
            Log::error('DeepSeek2API PoW 求解器返回无效结果', [
                'stdout' => substr($stdout, 0, 500),
                'stderr' => substr($stderr, 0, 500),
            ]);
            $err = $result['error'] ?? '未知错误';
            throw new \RuntimeException('PoW 求解失败: ' . $err, 500);
        }

        return (int) $result['answer'];
    }

    /**
     * 构建 DeepSeek 真实请求体
     *
     * 关键字段（基于官方前端反向分析）：
     *  - chat_session_id: 必填，来自 /api/v0/chat_session/create
     *  - parent_message_id: 父消息 ID，首条消息为 null
     *  - model_type: 模型类型（chat / coder）
     *  - prompt: 提示词字符串（OpenAI messages 数组合并为单条 prompt）
     *  - ref_file_ids: 引用文件 ID 数组
     *  - thinking_enabled: 是否启用思考模式
     *  - search_enabled: 是否启用联网搜索
     *  - action: 操作类型，默认 null
     *  - preempt: 抢占标志，默认 null
     */
    protected function createRequestBody(
        array $params,
        array $modelInfo,
        string $sessionId,
        int|string|null $parentMessageId = null,
        ?string $prompt = null
    ): array {
        $body = [
            'chat_session_id' => $sessionId,
            // DeepSeek 上游期望 parent_message_id 为整数；数据库存储为 varchar，
            // 数字字符串需还原为 int，否则会触发 422 Unprocessable Entity
            'parent_message_id' => $this->normalizeParentMessageId($parentMessageId),
            'model_type' => $modelInfo['model_type'],
            'prompt' => $prompt ?? $this->buildPromptFromMessages($params['messages'] ?? []),
            'ref_file_ids' => [],
            'thinking_enabled' => $modelInfo['thinking_enabled'],
            'search_enabled' => false,
            'action' => null,
            // DeepSeek 要求 preempt 必须是 boolean，传 null 会触发 422 错误
            'preempt' => false,
        ];

        return $body;
    }

    /**
     * 规范化 parent_message_id 类型
     *
     * 数据库 sessions 表的 parent_message_id 为 varchar，
     * 但 DeepSeek 上游期望整数。数字字符串需还原为 int，
     * 非数字值（如 UUID）保持原样。
     */
    protected function normalizeParentMessageId(int|string|null $parentMessageId): int|string|null
    {
        if ($parentMessageId === null) {
            return null;
        }
        if (is_int($parentMessageId)) {
            return $parentMessageId;
        }
        // 纯数字字符串转整数
        if (is_string($parentMessageId) && ctype_digit($parentMessageId)) {
            return (int) $parentMessageId;
        }
        return $parentMessageId;
    }

    /**
     * 将 OpenAI 多轮 messages 合并为 DeepSeek 单条 prompt
     *
     * DeepSeek 接口只接受单条 prompt 字符串，需要把 OpenAI 的多轮 messages
     * 按角色拼接为一段文本。最后一条 user 消息作为主输入，前面的消息作为上下文。
     *
     * 合并策略：
     *  - system 消息：作为系统指令前缀
     *  - 历史对话：按 "角色: 内容" 格式拼接
     *  - 最后一条 user 消息：作为 prompt 主体
     */
    protected function buildPromptFromMessages(array $messages): string
    {
        if (empty($messages)) {
            return '';
        }

        // 只有一条消息直接返回内容
        if (count($messages) === 1) {
            $content = $messages[0]['content'] ?? '';
            return is_string($content) ? $content : json_encode($content, JSON_UNESCAPED_UNICODE);
        }

        // 多条消息：按角色拼接
        $parts = [];
        $systemPrefix = '';
        $lastUserContent = '';

        foreach ($messages as $i => $msg) {
            $role = $msg['role'] ?? 'user';
            $content = $msg['content'] ?? '';
            $content = is_string($content) ? $content : json_encode($content, JSON_UNESCAPED_UNICODE);

            // system 消息单独提取作为前缀
            if ($role === 'system') {
                $systemPrefix = $content;
                continue;
            }

            // 最后一条 user 消息单独保存，作为 prompt 主体
            if ($role === 'user' && $i === count($messages) - 1) {
                $lastUserContent = $content;
                continue;
            }

            // 其他历史消息按角色拼接
            $roleLabel = match ($role) {
                'user' => '用户',
                'assistant' => '助手',
                default => $role,
            };
            $parts[] = $roleLabel . ': ' . $content;
        }

        $prompt = '';
        if ($systemPrefix !== '') {
            $prompt .= $systemPrefix . "\n\n";
        }
        if (!empty($parts)) {
            $prompt .= implode("\n\n", $parts) . "\n\n";
        }
        $prompt .= $lastUserContent;

        return $prompt;
    }

    /**
     * 创建 HTTP 客户端，携带完整浏览器 headers
     */
    protected function createClient(string $userToken): Client
    {
        return new Client([
            'timeout' => $this->timeout,
            'verify' => $this->shouldVerifySsl(),
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $userToken,
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
                'Accept' => 'application/json, text/event-stream',
                'Origin' => $this->baseUrl,
                'Referer' => $this->baseUrl . '/',
                'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
                'Sec-Ch-Ua' => '"Google Chrome";v="125", "Chromium";v="125", "Not.A/Brand";v="24"',
                'Sec-Ch-Ua-Mobile' => '?0',
                'Sec-Ch-Ua-Platform' => '"Windows"',
                'Sec-Fetch-Dest' => 'empty',
                'Sec-Fetch-Mode' => 'cors',
                'Sec-Fetch-Site' => 'same-origin',
            ],
        ]);
    }

    /**
     * 流式逐行读取（生成器）
     *
     * 同时支持按 \n 和 \r\n 分割，并正确处理 SSE 双换行边界。
     */
    protected function readStreamLines($body): \Generator
    {
        $buffer = '';
        while (!$body->eof()) {
            $buffer .= $body->read(1024);
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $pos);
                $buffer = substr($buffer, $pos + 1);
                $line = trim($line);
                if ($line !== '') {
                    yield $line;
                }
            }
        }
        if (trim($buffer) !== '') {
            yield trim($buffer);
        }
    }

    /**
     * 解析单行 SSE 数据
     *
     * DeepSeek 真实 SSE 使用 JSON-Patch 风格：
     *  - event: ready / update_session / finish / title / close（控制事件，部分需消费后续 data）
     *  - data: {"v":{"response":{...}}}  初始完整对象，提取 message_id/parent_id
     *  - data: {"p":"response/content","o":"APPEND","v":"你好"}  路径追加内容
     *  - data: {"v":"！"}  续接上一条 APPEND，沿用同一路径
     *  - data: {"p":"response/accumulated_token_usage","o":"SET","v":83}  设置 usage
     *  - data: {"p":"response/status","v":"FINISHED"}  结束信号
     *  - data: {"p":"response/thinking","o":"APPEND","v":"..."}  思考内容（reasoner）
     *  - data: {"p":"response/message_id","o":"SET","v":N}  续问场景下的消息 ID（备用提取）
     *  - data: {"p":"response/parent_id","o":"SET","v":N}  续问场景下的父消息 ID（备用提取）
     *  - event: title 后跟 data: {"p":"session/title","o":"SET","v":"标题"} 或裸字符串
     *
     * 返回 ['content' => ..., 'reasoning' => ..., 'usage' => ..., 'finish_reason' => ..., 'response_message_id' => ..., 'parent_message_id' => ..., 'title' => ...]
     */
    protected function parseStreamLine(string $line): ?array
    {
        // event: 行记录事件名，留给后续 data: 行消费
        if (str_starts_with($line, 'event:')) {
            $this->lastEvent = trim(substr($line, 6));
            return null;
        }

        // 提取 data: 负载
        if (str_starts_with($line, 'data:')) {
            $payload = trim(substr($line, 5));
            if ($payload === '[DONE]' || $payload === '') {
                return null;
            }
        } else {
            $payload = $line;
        }

        // 消费 event 上下文
        $eventContext = $this->lastEvent;
        $this->lastEvent = null;

        // 先尝试 JSON 解析，未能解析的 payload 在 event: title 场景下作为裸标题处理
        $data = json_decode($payload, true);

        // event: title 后跟的裸字符串 payload（如 data: "标题"）
        if ($eventContext === 'title' && !is_array($data)) {
            $title = trim($payload, "\"'");
            if ($title !== '') {
                return $this->buildTitleResult($title);
            }
            return null;
        }

        if (!is_array($data)) {
            return null;
        }

        // 错误响应
        if (isset($data['error']) || (isset($data['code']) && $data['code'] !== 0 && $data['code'] !== 200)) {
            $msg = $data['error']['message']
                ?? $data['message']
                ?? $data['msg']
                ?? 'DeepSeek API 返回错误';
            throw new \RuntimeException($msg);
        }

        // 业务错误：biz_code 非 0 表示失败
        $bizCode = $data['data']['biz_code'] ?? $data['biz_code'] ?? null;
        if ($bizCode !== null && (int) $bizCode !== 0) {
            $bizMsg = $data['data']['biz_msg'] ?? $data['biz_msg'] ?? '';
            throw new \RuntimeException('DeepSeek 业务错误: ' . $bizMsg . ' (code=' . $bizCode . ')');
        }

        if (isset($data['request_message_id']) || isset($data['response_message_id'])) {
            return [
                'content' => '',
                'usage' => null,
                'finish_reason' => null,
                'request_message_id' => isset($data['request_message_id']) ? (int) $data['request_message_id'] : null,
                'response_message_id' => isset($data['response_message_id']) ? (int) $data['response_message_id'] : null,
            ];
        }

        // ===== DeepSeek JSON-Patch 格式 =====

        // 带 path 的操作：{"p":"response/content","o":"APPEND","v":"..."}
        if (isset($data['p']) && is_string($data['p'])) {
            $path = $data['p'];
            $op = $data['o'] ?? null;
            $value = $data['v'] ?? null;

            // 记录当前路径，供后续无 path 的续接行使用
            if ($op === 'APPEND') {
                $this->currentStreamPath = $path;
            }

            return $this->parseJsonPatchOperation($path, $op, $value);
        }

        // 无 path 的续接行：{"v":"..."}，沿用上一条 APPEND 的路径
        if (array_key_exists('v', $data) && count($data) === 1) {
            return $this->parseContinuationValue($data['v']);
        }

        // 初始完整对象：{"v":{"response":{...}}}
        if (isset($data['v']) && is_array($data['v'])) {
            $response = $data['v']['response'] ?? null;
            if (is_array($response)) {
                return [
                    'content' => '',
                    'usage' => null,
                    'finish_reason' => null,
                    'response_message_id' => isset($response['message_id']) ? (int) $response['message_id'] : null,
                    'parent_message_id' => isset($response['parent_id']) ? (int) $response['parent_id'] : null,
                ];
            }
            return null;
        }

        // event: title 后跟 data: {"title":"xxx"} 或 {"p":"session/title","o":"SET","v":"xxx"} 已在 JSON-Patch 分支处理
        if ($eventContext === 'title' && isset($data['title']) && is_string($data['title'])) {
            return $this->buildTitleResult($data['title']);
        }

        // 兼容旧格式：OpenAI 标准 {choices:[...]}
        $choice = $data['choices'][0] ?? null;
        if ($choice) {
            $content = $choice['delta']['content']
                ?? $choice['message']['content']
                ?? $choice['content']
                ?? '';
            return [
                'content' => is_string($content) ? $content : '',
                'usage' => $data['usage'] ?? null,
                'finish_reason' => $choice['finish_reason'] ?? null,
            ];
        }

        return null;
    }

    /**
     * 构造标题事件解析结果
     */
    protected function buildTitleResult(string $title): array
    {
        return [
            'content' => '',
            'usage' => null,
            'finish_reason' => null,
            'title' => $title,
        ];
    }

    /**
     * 解析 JSON-Patch 操作
     *
     * 路径映射：
     *  - response/content         -> 正文内容（APPEND）
     *  - response/thinking        -> 思考内容（APPEND，reasoner 模型）
     *  - response/accumulated_token_usage -> token 用量（SET）
     *  - response/status          -> 状态（FINISHED 表示结束）
     *  - response/message_id      -> 当前响应消息 ID（SET，续问场景下备用提取）
     *  - response/parent_id       -> 父消息 ID（SET，续问场景下备用提取）
     *  - response/title           -> 会话标题（SET）
     *  - session/title            -> 会话标题（SET，由 event: title 触发）
     */
    protected function parseJsonPatchOperation(string $path, ?string $op, mixed $value): ?array
    {
        // 正文内容追加
        if ($path === 'response/content' && $op === 'APPEND') {
            return [
                'content' => is_string($value) ? $value : '',
                'usage' => null,
                'finish_reason' => null,
            ];
        }

        // 思考内容追加（reasoner 模型）
        if ($path === 'response/thinking' && $op === 'APPEND') {
            return [
                'content' => is_string($value) ? $value : '',
                'reasoning' => true,
                'usage' => null,
                'finish_reason' => null,
            ];
        }

        // token 用量设置
        if ($path === 'response/accumulated_token_usage' && $op === 'SET') {
            $usage = $this->normalizeUsage($value);
            return [
                'content' => '',
                'usage' => $usage,
                'finish_reason' => null,
            ];
        }

        // 状态设置
        if ($path === 'response/status') {
            if ($value === 'FINISHED') {
                return [
                    'content' => '',
                    'usage' => null,
                    'finish_reason' => 'stop',
                ];
            }
            return null;
        }

        // 续问场景下的消息 ID 设置（备用提取，避免依赖 ready 事件）
        if ($path === 'response/message_id' && $op === 'SET') {
            return [
                'content' => '',
                'usage' => null,
                'finish_reason' => null,
                'response_message_id' => $this->normalizeMessageId($value),
            ];
        }

        if ($path === 'response/parent_id' && $op === 'SET') {
            return [
                'content' => '',
                'usage' => null,
                'finish_reason' => null,
                'parent_message_id' => $this->normalizeMessageId($value),
            ];
        }

        // 会话标题（响应/会话两种路径均可能出现）
        if (($path === 'response/title' || $path === 'session/title') && $op === 'SET') {
            return $this->buildTitleResult(is_string($value) ? $value : '');
        }

        // 其他路径忽略
        return null;
    }

    /**
     * 将上游返回的消息 ID 规范化为 int
     *
     * DeepSeek 偶尔将 ID 序列化为字符串，统一转为 int 便于后续比较与存储。
     */
    protected function normalizeMessageId(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return $value;
        }
        if (is_string($value) && preg_match('/^-?\d+$/', $value)) {
            return (int) $value;
        }
        return null;
    }

    /**
     * 解析续接行 {"v":"..."}，沿用 currentStreamPath 上下文
     */
    protected function parseContinuationValue(mixed $value): ?array
    {
        // 仅当上一条是 content 或 thinking 的 APPEND 时，续接才有意义
        if ($this->currentStreamPath === 'response/content') {
            return [
                'content' => is_string($value) ? $value : '',
                'usage' => null,
                'finish_reason' => null,
            ];
        }

        if ($this->currentStreamPath === 'response/thinking') {
            return [
                'content' => is_string($value) ? $value : '',
                'reasoning' => true,
                'usage' => null,
                'finish_reason' => null,
            ];
        }

        // 无上下文或非内容路径，忽略
        return null;
    }

    /**
     * 将 DeepSeek 的 token 用量数据规范化为 OpenAI usage 格式
     *
     * DeepSeek 返回示例：{"total_tokens":83,"prompt_tokens":10,"completion_tokens":73,"reasoning_tokens":0}
     */
    protected function normalizeUsage(mixed $value): ?array
    {
        if (!is_array($value)) {
            // 有时 accumulated_token_usage 直接是整数（总 token 数）
            if (is_int($value) || is_float($value)) {
                return [
                    'total_tokens' => (int) $value,
                    'prompt_tokens' => 0,
                    'completion_tokens' => (int) $value,
                ];
            }
            return null;
        }

        return [
            'prompt_tokens' => (int) ($value['prompt_tokens'] ?? 0),
            'completion_tokens' => (int) ($value['completion_tokens'] ?? 0),
            'total_tokens' => (int) ($value['total_tokens'] ?? 0),
        ];
    }

    /**
     * 当上游未返回 usage 时，按字符数粗略估算
     */
    protected function estimateUsage(array $params, string $content): array
    {
        $promptChars = 0;
        foreach ($params['messages'] ?? [] as $msg) {
            $c = is_string($msg['content']) ? $msg['content'] : json_encode($msg['content']);
            $promptChars += strlen($c);
        }
        $completionChars = strlen($content);
        return [
            'prompt_tokens' => (int) ceil($promptChars / 4),
            'completion_tokens' => (int) ceil($completionChars / 4),
            'total_tokens' => (int) ceil(($promptChars + $completionChars) / 4),
        ];
    }

    /**
     * 根据 HTTP 状态码与响应体构造带语义的异常
     */
    protected function buildHttpException(int $statusCode, string $body): \RuntimeException
    {
        $errJson = json_decode($body, true);
        $baseMsg = $errJson['error']['message']
            ?? $errJson['message']
            ?? $errJson['msg']
            ?? 'DeepSeek API 返回错误: HTTP ' . $statusCode;

        $mappedCode = match ($statusCode) {
            401 => 401,
            403 => 403,
            404 => 404,
            429 => 429,
            500, 502, 503, 504 => 502,
            default => 502,
        };

        $message = match ($statusCode) {
            401 => 'DeepSeek 账号未授权，请重新登录或检查账号',
            403 => '请求被拒绝，可能需要验证码或触发风控',
            429 => 'DeepSeek API 调用过于频繁，请稍后再试',
            500, 502, 503, 504 => 'DeepSeek 服务暂时不可用，请稍后重试',
            default => $baseMsg,
        };

        return new \RuntimeException($message, $mappedCode);
    }

    /**
     * 安全读取响应体 — 流式响应已部分消费或读取异常时返回空字符串
     */
    protected function safeReadBody($response): string
    {
        try {
            $body = $response->getBody();
            if ($body->isReadable()) {
                $contents = $body->getContents();
                return $contents === '' ? (string) $body : $contents;
            }
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 读取错误响应体失败', ['error' => $e->getMessage()]);
        }
        return '';
    }

    protected function getModelInfo(string $modelName): ?array
    {
        return self::MODEL_REGISTRY[$modelName] ?? null;
    }

    protected function prepareConversationContext(array $params, array $modelInfo, Client $client, string $clientIp): array
    {
        $messages = $params['messages'] ?? [];
        $existingSession = $this->sessionManager->findExistingSession($messages, $params['model'], $clientIp);

        if ($existingSession) {
            $prompt = $this->extractLatestUserMessage($messages);
            if ($prompt === '') {
                $prompt = $this->buildPromptFromMessages($messages);
            }

            Log::info('DeepSeek2API 续问复用会话', [
                'chat_session_id' => $existingSession->chat_session_id,
                'parent_message_id' => $existingSession->parent_message_id,
                'message_count' => $existingSession->message_count,
            ]);

            return [
                'session_id' => $existingSession->chat_session_id,
                'is_continuation' => true,
                'parent_message_id' => $existingSession->parent_message_id,
                'request_body' => $this->createRequestBody(
                    $params,
                    $modelInfo,
                    $existingSession->chat_session_id,
                    $existingSession->parent_message_id,
                    $prompt
                ),
            ];
        }

        $sessionId = $this->createChatSession($client);

        return [
            'session_id' => $sessionId,
            'is_continuation' => false,
            'parent_message_id' => null,
            'request_body' => $this->createRequestBody($params, $modelInfo, $sessionId),
        ];
    }

    protected function extractLatestUserMessage(array $messages): string
    {
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            $message = $messages[$i];
            if (($message['role'] ?? 'user') !== 'user') {
                continue;
            }

            $content = $message['content'] ?? '';

            return is_string($content)
                ? $content
                : json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return '';
    }

    protected function storeResponseContextSafely(
        array $messages,
        string $assistantContent,
        string $model,
        string $clientIp,
        string $sessionId,
        int|string|null $responseMessageId,
        ?string $title = null
    ): void {
        if ($assistantContent === '' || $sessionId === '' || $responseMessageId === null) {
            Log::warning('DeepSeek2API 会话映射写入被跳过', [
                'reason' => match (true) {
                    $assistantContent === '' => 'empty_content',
                    $sessionId === '' => 'empty_session',
                    default => 'missing_response_message_id',
                },
                'session_id' => $sessionId,
                'content_length' => strlen($assistantContent),
            ]);
            return;
        }

        try {
            $this->sessionManager->storeResponseContext(
                $messages,
                $assistantContent,
                $model,
                $clientIp,
                $sessionId,
                $responseMessageId,
                $title
            );
        } catch (\Throwable $e) {
            Log::warning('DeepSeek2API 会话映射写入失败', ['error' => $e->getMessage()]);
        }
    }

    /**
     * 是否启用 SSL 证书校验
     *
     * 生产环境必须开启；本地开发若遇 cURL error 60 可临时关闭。
     */
    protected function shouldVerifySsl(): bool
    {
        return (bool) (int) $this->getConfig('verify_ssl', 1);
    }

    /**
     * 读取配置项，password 字段自动解密
     */
    protected function getConfig(string $name, mixed $default = null): mixed
    {
        try {
            $item = ConfigItem::where('code', 'app_cmspro_deepseek2api_' . $name)->first();
            $value = $item ? $item->value : $default;

            if ($name === 'password' && !empty($value)) {
                try {
                    $value = \Illuminate\Support\Facades\Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    // 已是明文或解密失败，保持原值
                }
            }

            return $value;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
