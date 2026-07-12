<?php

namespace App\Apps\CmsproAidev\Controllers\Admin\Api;

use App\Apps\CmsproAidev\Models\Conversation;
use App\Apps\CmsproAidev\Models\Project;
use App\Apps\CmsproAidev\Models\Skill;
use App\Apps\CmsproAidev\Services\AidevService;
use App\Apps\CmsproAidev\Services\ProjectService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class AidevApiController extends Controller
{
    public function __construct(
        protected AidevService $aidevService,
        protected ProjectService $projectService
    ) {}

    public function chat(Request $request): array
    {
        $request->validate([
            'message' => 'required|string|max:200000',
            'project_id' => 'nullable|integer|exists:app_cmspro_aidev_projects,id',
        ]);

        if (!$this->aidevService->isConfigured()) {
            return ApiResponse::error(1001, 'AI服务未配置，请先在设置中填写API密钥');
        }

        $message = $request->input('message');
        $projectId = $request->input('project_id');
        $messages = $this->buildMessages($message, $projectId);

        // 调用 AI
        $response = $this->aidevService->chat($messages, null, $projectId);

        if (!$response['success']) {
            return ApiResponse::error(1002, $response['message']);
        }

        $aiContent = $response['content'];

        // 解析生成的文件
        $generatedFiles = $this->aidevService->parseGeneratedFiles($aiContent);

        // 写入文件
        $writeResults = [];
        if (!empty($generatedFiles)) {
            $writeResults = $this->aidevService->writeFiles($generatedFiles, $projectId ?? 0);
        }

        // 保存对话历史
        if ($projectId) {
            $this->projectService->addConversation($projectId, 'user', $message, [
                'tokens_used' => $response['usage']['prompt_tokens'] ?? 0,
            ]);

            $this->projectService->addConversation($projectId, 'assistant', $aiContent, [
                'generated_files' => array_column($writeResults, 'path'),
                'tokens_used' => $response['usage']['total_tokens'] ?? 0,
            ]);
        }

        return ApiResponse::success([
            'content' => $aiContent,
            'files' => $writeResults,
            'usage' => $response['usage'] ?? [],
            'duration' => $response['duration'] ?? 0,
        ]);
    }

    /**
     * 流式对话 API，返回 SSE 响应
     * SSE 数据格式按 type 分离：thinking / content / usage / error / [DONE]
     */
    public function chatStream(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:200000',
            'session_id' => 'nullable|integer',
            'project_id' => 'nullable|integer|exists:app_cmspro_aidev_projects,id',
            'model_id' => 'nullable|integer',
            'images' => 'nullable|array',
            'images.*' => 'string',
        ]);

        $message = $request->input('message');
        $projectId = $request->input('project_id');
        $sessionId = $request->input('session_id');
        $modelId = $request->input('model_id');
        $images = $request->input('images', []);

        // 加载 session：优先用 session_id；若没有 session_id 但有 project_id，查找项目的第一个 session
        if (!$sessionId && $projectId) {
            $session = \App\Apps\CmsproAidev\Models\Session::where('project_id', $projectId)->first();
            if ($session) {
                $sessionId = $session->id;
            }
        }

        // 如果 projectId 为空但 sessionId 有，从 session 反查 projectId
        if (!$projectId && $sessionId) {
            $session = \App\Apps\CmsproAidev\Models\Session::find($sessionId);
            if ($session) {
                $projectId = $session->project_id;
            }
        }

        // 注：不再在此处做 isConfigured() 早返回，因为用户可能指定 model_id 使用模型自带 api_key
        // 配置缺失由 AidevService::chatStream 内部的 loadModelConfig 处理，会 yield 错误 SSE

        $messages = $this->buildMessages($message, $projectId, $sessionId, $modelId);

        // 更新会话的 model_id（用于判断后续对话是否需要重新发送 system prompt）
        if ($sessionId && $modelId) {
            $session = \App\Apps\CmsproAidev\Models\Session::find($sessionId);
            if ($session && $session->model_id != $modelId) {
                $session->update(['model_id' => $modelId]);
            }
        }

        $generator = $this->aidevService->chatStream($messages, $modelId, $images, $projectId);
        $projectService = $this->projectService;
        $aidevService = $this->aidevService;

        return response()->stream(function () use ($generator, $projectId, $sessionId, $modelId, $message, $images, $projectService, $aidevService) {
            // 安全清除输出缓冲，确保数据即时发送
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }
            @ob_implicit_flush(true);

            $fullContent = '';
            $fullThinking = '';
            $usage = null;
            $toolCallsLog = []; // 累积工具调用记录
            $buffer = ''; // 用于处理跨 chunk 的不完整 SSE 行

            foreach ($generator as $chunk) {
                // 拼接缓冲，按行处理（兼容跨 chunk 的不完整行）
                $buffer .= $chunk;
                $lines = explode("\n", $buffer);
                // 最后一段可能是不完整行，保留到下次处理
                $buffer = array_pop($lines);

                foreach ($lines as $line) {
                    $this->emitTypedSse($line, $fullContent, $fullThinking, $usage, $toolCallsLog);
                    @ob_flush();
                    @flush();
                }
            }

            // 处理 buffer 中残留的最后一段
            if ($buffer !== '') {
                $this->emitTypedSse($buffer, $fullContent, $fullThinking, $usage, $toolCallsLog);
                @ob_flush();
                @flush();
            }

            // 有内容、思考过程或工具调用时保存（避免工具调用场景下丢失对话记录）
            if (!empty($fullContent) || !empty($fullThinking) || !empty($toolCallsLog)) {
                // 如果没有项目 ID，自动创建一个临时项目，确保对话和文件能保存
                if (!$projectId) {
                    try {
                        $project = $projectService->create([
                            'name' => mb_substr($message, 0, 30) ?: '临时项目',
                            'app_id' => '',
                            'description' => '自动创建的临时项目',
                        ]);
                        $projectId = $project->id;
                        // 项目创建时会自动创建默认会话，回填 sessionId
                        if (!$sessionId) {
                            $session = \App\Apps\CmsproAidev\Models\Session::where('project_id', $projectId)->first();
                            if ($session) {
                                $sessionId = $session->id;
                            }
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('创建临时项目失败', [
                            'error' => $e->getMessage(),
                        ]);
                    }
                }

                // 解析并写入文件
                $generatedFiles = $aidevService->parseGeneratedFiles($fullContent);
                $writeResults = [];
                if (!empty($generatedFiles)) {
                    $writeResults = $aidevService->writeFiles($generatedFiles, (int) $projectId);
                }

                // 将工具调用记录格式化为 Markdown 追加到 content，确保刷新后可见
                $contentToSave = $fullContent;
                if (!empty($toolCallsLog)) {
                    $contentToSave = $this->formatToolCallsLog($toolCallsLog, $fullContent);
                }

                // 保存对话
                if ($projectId) {
                    $projectService->addConversation($projectId, 'user', $message, [
                        'session_id' => $sessionId,
                        'input_images' => $images ?: null,
                        'tokens_used' => 0,
                    ]);
                    $projectService->addConversation($projectId, 'assistant', $contentToSave, [
                        'session_id' => $sessionId,
                        'model' => $modelId ? (\App\Apps\CmsproAidev\Models\ModelConfig::find($modelId)?->model) : null,
                        'thinking_content' => $fullThinking ?: null,
                        'generated_files' => array_column($writeResults, 'path'),
                        'tokens_used' => $usage['total_tokens'] ?? 0,
                    ]);
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * 解析上游 SSE 行并按 type 重新组装输出
     * - delta.reasoning_content -> type=thinking
     * - delta.content           -> type=content
     * - usage.total_tokens      -> type=usage
     * - error.message           -> type=error
     * - tool_call/tool_result   -> 透传并累积到 toolCallsLog
     * - [DONE]                  -> 原样转发
     */
    private function emitTypedSse(string $line, string &$fullContent, string &$fullThinking, ?array &$usage, array &$toolCallsLog): void
    {
        $line = trim($line);
        if (empty($line) || !str_starts_with($line, 'data: ')) {
            return;
        }
        $jsonStr = substr($line, 6);
        if ($jsonStr === '[DONE]') {
            echo 'data: [DONE]' . "\n\n";
            return;
        }
        $json = json_decode($jsonStr, true);
        if (!is_array($json)) {
            return;
        }

        // 工具调用类型：透传给前端并累积到日志
        if (isset($json['type']) && in_array($json['type'], ['tool_call', 'tool_result'])) {
            echo 'data: ' . json_encode($json) . "\n\n";
            if (ob_get_level()) { ob_flush(); }
            flush();

            if ($json['type'] === 'tool_call') {
                $toolCallsLog[] = [
                    'type' => 'tool_call',
                    'name' => $json['name'] ?? '',
                    'arguments' => $json['arguments'] ?? [],
                    'call_id' => $json['call_id'] ?? '',
                ];
            } else {
                $toolCallsLog[] = [
                    'type' => 'tool_result',
                    'call_id' => $json['call_id'] ?? '',
                    'name' => $json['name'] ?? '',
                    'result' => $json['result'] ?? null,
                    'error' => $json['error'] ?? null,
                    'success' => $json['success'] ?? false,
                ];
            }
            return;
        }

        // typed 格式：processStreamRound 已将数据解析为 type 分离格式
        if (isset($json['type'])) {
            if ($json['type'] === 'error' && isset($json['message'])) {
                echo 'data: ' . json_encode(['type' => 'error', 'message' => $json['message']]) . "\n\n";
                return;
            }
            if ($json['type'] === 'thinking' && isset($json['content'])) {
                $fullThinking .= $json['content'];
                echo 'data: ' . json_encode($json) . "\n\n";
                return;
            }
            if ($json['type'] === 'content' && isset($json['content'])) {
                $fullContent .= $json['content'];
                echo 'data: ' . json_encode($json) . "\n\n";
                return;
            }
            if ($json['type'] === 'usage' && isset($json['tokens'])) {
                $usage['total_tokens'] = (int) $json['tokens'];
                echo 'data: ' . json_encode($json) . "\n\n";
                return;
            }
        }

        // 兼容原始 API 响应格式（有 choices 字段）
        if (isset($json['error']['message'])) {
            echo 'data: ' . json_encode(['type' => 'error', 'message' => $json['error']['message']]) . "\n\n";
            return;
        }
        $delta = $json['choices'][0]['delta'] ?? [];
        if (!empty($delta['reasoning_content'])) {
            $fullThinking .= $delta['reasoning_content'];
            echo 'data: ' . json_encode(['type' => 'thinking', 'content' => $delta['reasoning_content']]) . "\n\n";
        }
        if (!empty($delta['content'])) {
            $fullContent .= $delta['content'];
            echo 'data: ' . json_encode(['type' => 'content', 'content' => $delta['content']]) . "\n\n";
        }
        if (isset($json['usage']['total_tokens'])) {
            $usage['total_tokens'] = (int) $json['usage']['total_tokens'];
            echo 'data: ' . json_encode(['type' => 'usage', 'tokens' => $usage['total_tokens']]) . "\n\n";
        }
    }

    /**
     * 将工具调用记录格式化为 Markdown，追加到 AI 回复内容末尾
     * 确保 refresh 后仍可在对话中查看工具调用过程
     */
    private function formatToolCallsLog(array $toolCallsLog, string $fullContent): string
    {
        // 按 call_id 将 tool_call 与 tool_result 配对
        $calls = [];
        $results = [];
        foreach ($toolCallsLog as $entry) {
            if ($entry['type'] === 'tool_call') {
                $calls[$entry['call_id']] = $entry;
            } else {
                $results[$entry['call_id']] = $entry;
            }
        }

        $count = count($calls);
        $md = "\n\n<details class=\"tool-calls-log\">\n";
        $md .= "<summary>🔧 工具调用记录（{$count} 次）</summary>\n\n";

        foreach ($calls as $callId => $call) {
            $name = $call['name'];
            $args = $call['arguments'];
            $result = $results[$callId] ?? null;

            $md .= "#### 🔧 {$name}\n\n";
            $md .= "**参数：**\n```json\n" . json_encode($args, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n```\n\n";

            if ($result !== null) {
                if (!empty($result['success'])) {
                    $resultText = $result['result'];
                    if (is_array($resultText)) {
                        $resultText = json_encode($resultText, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    }
                    // 截断过长的结果
                    if (mb_strlen($resultText) > 2000) {
                        $resultText = mb_substr($resultText, 0, 2000) . "\n... (结果已截断，共 " . mb_strlen($resultText) . " 字符)";
                    }
                    $md .= "**结果：**\n```\n{$resultText}\n```\n\n";
                } else {
                    $errorMsg = $result['error'] ?? '执行失败';
                    $md .= "**结果：** ❌ 失败 - {$errorMsg}\n\n";
                }
            }
            $md .= "---\n\n";
        }

        $md .= "</details>\n";

        // content 为空时只返回工具调用记录
        return $fullContent !== '' ? $fullContent . $md : $md;
    }

    /**
     * 构建对话上下文消息，含历史截断
     * 优先按 session_id 加载历史，回退到 project_id
     */
    private function buildMessages(string $message, ?int $projectId, ?int $sessionId = null, ?int $modelId = null): array
    {
        $projectContext = '';

        if ($projectId) {
            $project = Project::find($projectId);
            if ($project) {
                $appName = $this->projectService->appIdToDirectoryName($project->app_id);
                $projectContext = "当前项目信息（必须严格遵守）：\n";
                $projectContext .= "- 项目名称：{$project->name}\n";
                $projectContext .= "- 应用ID（app_id）：{$project->app_id}\n";
                $projectContext .= "- 目录名：{$appName}\n";
                $projectContext .= "- 所有文件必须生成在 app/Apps/{$appName}/ 目录下\n";
                $projectContext .= "- 严禁编造或使用其他 app_id 和目录名\n";
                if (!empty($project->description)) {
                    $projectContext .= "- 项目描述：{$project->description}\n";
                }
            }
        }

        $maxRounds = 20;   // 保留最近20轮对话
        $maxChars = 30000; // 约8k token估算

        if ($sessionId) {
            $history = Conversation::where('session_id', $sessionId)
                ->orderBy('id', 'desc')
                ->limit($maxRounds * 2)
                ->get(['role', 'content'])
                ->reverse()
                ->values();
        } elseif ($projectId) {
            $history = Conversation::where('project_id', $projectId)
                ->orderBy('create_time', 'desc')
                ->limit($maxRounds * 2)
                ->get(['role', 'content'])
                ->reverse()
                ->values();
        } else {
            $history = collect();
        }

        $messages = [];

        // 同一会话+同一模型下，有历史对话时不重复发送 system prompt（节省 token）
        $needSystemPrompt = true;
        if ($sessionId && $modelId && $history->isNotEmpty()) {
            $session = \App\Apps\CmsproAidev\Models\Session::find($sessionId);
            if ($session && $session->model_id == $modelId) {
                $needSystemPrompt = false;
            }
        }

        if ($needSystemPrompt) {
            $messages[] = ['role' => 'system', 'content' => $this->aidevService->getSystemPrompt($projectContext, $this->extractSkillNames($message))];
        }

        $totalChars = 0;
        foreach ($history as $item) {
            $totalChars += mb_strlen($item['content']);
            if ($totalChars > $maxChars) {
                break;
            }
            $messages[] = ['role' => $item['role'], 'content' => $item['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $message];
        return $messages;
    }

    /**
     * 从用户消息中提取引用的技能名称
     */
    private function extractSkillNames(string $message): array
    {
        $enabledSkills = Skill::where('enabled', 1)->pluck('name')->toArray();
        $found = [];

        foreach ($enabledSkills as $skillName) {
            // 使用词边界匹配，避免部分匹配
            if (preg_match('/\b' . preg_quote($skillName, '/') . '\b/i', $message)) {
                $found[] = $skillName;
            }
        }

        return $found;
    }

    public function projects(): array
    {
        $projects = $this->projectService->list();
        return ApiResponse::success($projects);
    }

    /**
     * 获取系统中已安装的应用列表（用于导入）
     */
    public function installedApps(): array
    {
        $apps = [];
        $appsDir = base_path('app/Apps');

        if (!is_dir($appsDir)) {
            return ApiResponse::success($apps);
        }

        $dirs = scandir($appsDir);
        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }
            $manifestPath = $appsDir . '/' . $dir . '/manifest.json';
            if (!file_exists($manifestPath)) {
                continue;
            }

            $manifest = json_decode(file_get_contents($manifestPath), true);
            if (!$manifest) {
                continue;
            }

            $apps[] = [
                'app_id' => $manifest['id'] ?? '',
                'name' => $manifest['name'] ?? $dir,
                'description' => $manifest['description'] ?? '',
                'version' => $manifest['version'] ?? '',
                'directory' => $dir,
            ];
        }

        return ApiResponse::success($apps);
    }

    public function createProject(Request $request): array
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'app_id' => 'nullable|string|max:64',
            'description' => 'nullable|string|max:500',
        ]);

        $project = $this->projectService->create($request->all());
        return ApiResponse::success($project);
    }

    public function updateProject(Request $request, int $id): array
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'status' => 'nullable|integer|in:0,1,2',
        ]);

        $result = $this->projectService->update($id, $request->only(['name', 'description', 'status']));
        if ($result) {
            return ApiResponse::success();
        }
        return ApiResponse::error(400, '更新失败');
    }

    public function deleteProject(int $id): array
    {
        $result = $this->projectService->delete($id);
        if ($result) {
            return ApiResponse::success();
        }
        return ApiResponse::error(400, '删除失败');
    }

    public function conversations(int $id): array
    {
        $project = $this->projectService->find($id);
        if (!$project) {
            return ApiResponse::error(400, '项目不存在');
        }

        $conversations = $project->conversations()
            ->orderBy('create_time', 'asc')
            ->get(['id', 'role', 'content', 'generated_files', 'create_time'])
            ->map(function ($item) {
                $item->generated_files = $item->generated_files ?? [];
                return $item;
            })
            ->toArray();

        return ApiResponse::success($conversations);
    }

    /**
     * 删除对话消息及其回复
     * - 删除用户消息时，同时删除紧随其后的 AI 回复
     * - 删除 AI 消息时，仅删除该条消息
     *
     * 注意：使用 id（自增主键）而非 create_time 来确定消息顺序，
     * 因为 timestamp 字段精度为秒级，同一秒内插入的多条消息无法通过 create_time 区分先后。
     */
    public function deleteConversation($id): array
    {
        $conversation = Conversation::find($id);
        if (!$conversation) {
            return ApiResponse::error(400, '对话记录不存在');
        }

        $deletedIds = [$id];

        // 如果删除的是用户消息，同时删除紧随其后的 AI 回复（按 id 升序取下一条 assistant 消息）
        if ($conversation->role === 'user') {
            $reply = Conversation::where('project_id', $conversation->project_id)
                ->where('id', '>', $conversation->id)
                ->where('role', 'assistant')
                ->orderBy('id', 'asc')
                ->first();

            if ($reply) {
                $deletedIds[] = $reply->id;
                $reply->delete();
            }
        }

        $conversation->delete();

        return ApiResponse::success([
            'deleted_ids' => $deletedIds,
        ]);
    }

    /**
     * 重新生成 AI 回复
     * 找到指定 assistant 消息的上一条 user 消息，删除原 AI 回复后重新调用 AI
     */
    public function regenerate(Request $request, int $id): array
    {
        $conversation = Conversation::find($id);
        if (!$conversation || $conversation->role !== 'assistant') {
            return ApiResponse::error(400, '消息不存在或非AI回复');
        }

        $sessionId = $conversation->session_id;
        $projectId = $conversation->project_id;

        // 找到上一条用户消息
        $userMessage = Conversation::where('session_id', $sessionId)
            ->where('id', '<', $id)
            ->where('role', 'user')
            ->orderBy('id', 'desc')
            ->first();

        if (!$userMessage) {
            return ApiResponse::error(400, '找不到对应的用户消息');
        }

        // 删除原 AI 回复
        $conversation->delete();

        // 重新调用 AI（非流式）
        $messages = $this->buildMessages($userMessage->content, $projectId, $sessionId);
        $response = $this->aidevService->chat($messages, null, $projectId);

        if (!$response['success']) {
            return ApiResponse::error(1002, $response['message']);
        }

        $aiContent = $response['content'];
        $generatedFiles = $this->aidevService->parseGeneratedFiles($aiContent);
        $writeResults = [];
        if (!empty($generatedFiles)) {
            $writeResults = $this->aidevService->writeFiles($generatedFiles, $projectId ?? 0);
        }

        // 保存新的 AI 回复
        $this->projectService->addConversation($projectId ?? 0, 'assistant', $aiContent, [
            'session_id' => $sessionId,
            'generated_files' => array_column($writeResults, 'path'),
            'tokens_used' => $response['usage']['total_tokens'] ?? 0,
        ]);

        return ApiResponse::success([
            'content' => $aiContent,
            'files' => $writeResults,
            'usage' => $response['usage'] ?? [],
        ]);
    }

    /**
     * 编辑用户消息后重发
     * 更新用户消息内容，删除该消息之后的所有消息，重新调用 AI
     */
    public function editMessage(Request $request, int $id): array
    {
        $request->validate([
            'content' => 'required|string|max:200000',
        ]);

        $conversation = Conversation::find($id);
        if (!$conversation || $conversation->role !== 'user') {
            return ApiResponse::error(400, '消息不存在或非用户消息');
        }

        $sessionId = $conversation->session_id;
        $projectId = $conversation->project_id;

        // 更新消息内容
        $conversation->update(['content' => $request->input('content')]);

        // 删除该消息之后的所有消息
        Conversation::where('session_id', $sessionId)
            ->where('id', '>', $id)
            ->delete();

        // 重新调用 AI
        $messages = $this->buildMessages($request->input('content'), $projectId, $sessionId);
        $response = $this->aidevService->chat($messages, null, $projectId);

        if (!$response['success']) {
            return ApiResponse::error(1002, $response['message']);
        }

        $aiContent = $response['content'];
        $generatedFiles = $this->aidevService->parseGeneratedFiles($aiContent);
        $writeResults = [];
        if (!empty($generatedFiles)) {
            $writeResults = $this->aidevService->writeFiles($generatedFiles, $projectId ?? 0);
        }

        // 保存新的 AI 回复
        $this->projectService->addConversation($projectId ?? 0, 'assistant', $aiContent, [
            'session_id' => $sessionId,
            'generated_files' => array_column($writeResults, 'path'),
            'tokens_used' => $response['usage']['total_tokens'] ?? 0,
        ]);

        return ApiResponse::success([
            'content' => $aiContent,
            'files' => $writeResults,
            'usage' => $response['usage'] ?? [],
        ]);
    }

    /**
     * 导出项目对话记录为 ZIP（每个会话一个 MD 文件）
     */
    public function exportConversations($id)
    {
        $project = $this->projectService->find($id);
        if (!$project) {
            return ApiResponse::error(400, '项目不存在');
        }

        $sessions = $project->sessions()->orderBy('id', 'asc')->get();

        // 创建临时 ZIP 文件
        $zip = new \ZipArchive();
        $zipFilename = tempnam(sys_get_temp_dir(), 'aidev_export_') . '.zip';

        if ($zip->open($zipFilename, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return ApiResponse::error(500, '创建 ZIP 文件失败');
        }

        foreach ($sessions as $session) {
            $conversations = Conversation::where('session_id', $session->id)
                ->orderBy('id', 'asc')
                ->get(['role', 'content', 'thinking_content', 'model', 'tokens_used', 'create_time']);

            $md = $this->buildExportMd($session->title ?? ('会话 #' . $session->id), $conversations);

            $entryName = preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}_-]/u', '_', $session->title ?? ('session_' . $session->id)) . '.md';
            $zip->addFromString($entryName, $md);
        }

        $zip->close();

        $downloadName = 'conversations_' . preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}]/u', '_', $project->name) . '_' . date('Ymd_His') . '.zip';
        $downloadName = preg_replace('/\s+/', '_', $downloadName);

        return response()->download($zipFilename, $downloadName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    /**
     * 生成会话 Markdown 内容（导出用）
     */
    private function buildExportMd(string $title, $conversations): string
    {
        $md = "# {$title} - 对话记录\n\n";
        $md .= "> 导出时间：" . date('Y-m-d H:i:s') . "\n\n---\n\n";

        foreach ($conversations as $item) {
            $role = $item['role'] === 'user' ? '## 用户' : '## AI助手';
            $md .= $role . "\n\n";

            if (!empty($item['thinking_content'])) {
                $md .= "<details>\n<summary>思考过程</summary>\n\n" . $item['thinking_content'] . "\n\n</details>\n\n";
            }

            $md .= $item['content'] . "\n\n";

            $meta = [];
            if (!empty($item['model'])) {
                $meta[] = '模型：' . $item['model'];
            }
            if (!empty($item['tokens_used'])) {
                $meta[] = '消耗：' . $item['tokens_used'] . ' tokens';
            }
            if (!empty($meta)) {
                $md .= '> ' . implode(' | ', $meta) . "\n\n";
            }

            $md .= "---\n\n";
        }

        return $md;
    }

    // settings() 和 saveSettings() 已移至 SettingApiController

    /**
     * 测试 API 连通性
     */
    public function testConnection(Request $request): array
    {
        $modelId = $request->input('model_id') ? (int) $request->input('model_id') : null;
        $result = $this->aidevService->testConnection($modelId);
        return ApiResponse::success($result);
    }

    // fileTree(), fileRead(), fileSave(), resolveSecurePath(), scanDirectory() 已移至 FileApiController

    // runArtisan(), artisanCommands(), ARTISAN_WHITELIST 已移至 ArtisanApiController
}

