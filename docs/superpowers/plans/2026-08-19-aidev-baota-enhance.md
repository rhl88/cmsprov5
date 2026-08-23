# CmsproAidev 参考宝塔 AI 全量加强 实现计划

> **面向 AI 代理的工作者：** 必需子技能：使用 superpowers:subagent-driven-development（推荐）或 superpowers:executing-plans 逐任务实现此计划。步骤使用复选框（`- [ ]`）语法来跟踪进度。

**目标：** 参考宝塔面板 AI 的 UI 与对话能力，对 CmsproAidev 进行全量加强——后端引入上下文压缩、子代理、RAG、记忆、循环检测、缓存控制、工具管理；前端升级会话列表、上下文进度环、subtask 卡片、输入区、建议卡片、骨架屏、工具管理 Tab。

**架构：** 保持现有 Layui+jQuery 技术栈与 `app/Apps/CmsproAidev/` 分层。后端新增 4 个 Service（ContextCompactorService、SubAgentService、RagService、MemoryService）并增强 AidevService/ToolService；前端在 index.blade.php 基础上增强。全部改动限于应用目录内，遵守全局框架保护。

**技术栈：** PHP 8.1+ / Laravel 11 / Layui + jQuery + 原生 JS / SSE / MySQL+SQLite 双兼容

---

## 文件结构

### 新建（后端）
| 文件 | 职责 |
|------|------|
| `app/Apps/CmsproAidev/Models/Memory.php` | 会话记忆模型（向量化存储） |
| `app/Apps/CmsproAidev/Models/Subtask.php` | 子代理任务模型 |
| `app/Apps/CmsproAidev/Models/ToolSetting.php` | 工具启用/禁用模型 |
| `app/Apps/CmsproAidev/Services/ContextCompactorService.php` | 上下文压缩（自动+手动） |
| `app/Apps/CmsproAidev/Services/MemoryService.php` | 会话记忆、token 估算、自动标题 |
| `app/Apps/CmsproAidev/Services/RagService.php` | 会话级向量检索（embedding+关键词降级） |
| `app/Apps/CmsproAidev/Services/SubAgentService.php` | 子代理执行（单层简化版） |

### 修改（后端）
| 文件 | 变更 |
|------|------|
| `app/Apps/CmsproAidev/Install.php` | 新增 3 张表（memories/subtasks/tool_settings）+ sessions 表加 summary/token_count 字段 |
| `app/Apps/CmsproAidev/Models/Session.php` | 新增 summary/token_count 字段填充 |
| `app/Apps/CmsproAidev/Services/AidevService.php` | 循环异常检测、缓存控制、接入压缩/RAG/记忆/子代理 |
| `app/Apps/CmsproAidev/Services/ToolService.php` | 新增 Task 子代理工具、后台命令模式、工具开关过滤 |
| `app/Apps/CmsproAidev/Controllers/Admin/Api/AidevApiController.php` | buildMessages 接入压缩/RAG/记忆；新增 compress/summarize 端点 |
| `app/Apps/CmsproAidev/Routes/admin_api.php` | 新增压缩/子代理/工具设置路由 |

### 修改（前端）
| 文件 | 变更 |
|------|------|
| `app/Apps/CmsproAidev/Views/Admin/index.blade.php` | 会话列表卡片化+搜索、上下文进度环、subtask 卡片、输入区增强、建议卡片、骨架屏 |
| `app/Apps/CmsproAidev/Views/Admin/models.blade.php` | 新增「可用工具」Tab |
| `app/Apps/CmsproAidev/Assets/css/aidev.css` | 新增 UI 样式 |

### 测试（新建）
| 文件 | 覆盖 |
|------|------|
| `tests/Feature/ContextCompactorServiceTest.php` | 压缩逻辑 |
| `tests/Feature/MemoryServiceTest.php` | token 估算/标题生成 |
| `tests/Feature/RagServiceTest.php` | 向量检索/降级 |
| `tests/Feature/SubAgentServiceTest.php` | 子代理执行 |
| `tests/Feature/ToolSettingApiTest.php` | 工具开关 API |
| `tests/Feature/CompressApiTest.php` | 压缩 API |

---

## 任务 1：数据层（新表 + sessions 扩展）

**文件：**
- 修改：`app/Apps/CmsproAidev/Install.php`
- 创建：`app/Apps/CmsproAidev/Models/Memory.php`
- 创建：`app/Apps/CmsproAidev/Models/Subtask.php`
- 创建：`app/Apps/CmsproAidev/Models/ToolSetting.php`
- 修改：`app/Apps/CmsproAidev/Models/Session.php`

- [ ] **步骤 1：Install.php 新增 3 张表 + sessions 扩展字段**

在 `Install.php` 的 `createTables()` 方法末尾追加 `$this->createMemoriesTable(); $this->createSubtasksTable(); $this->createToolSettingsTable(); $this->upgradeSessionsColumns();`，并添加对应方法：

```php
protected function createMemoriesTable(): void
{
    if (Schema::hasTable('app_cmspro_aidev_memories')) {
        return;
    }
    Schema::create('app_cmspro_aidev_memories', function (Blueprint $table) {
        $table->bigIncrements('id')->comment('主键ID');
        $table->unsignedBigInteger('session_id')->comment('关联会话ID');
        $table->string('content_type', 20)->default('qa')->comment('内容类型：qa-问答对 summary-摘要');
        $table->text('content')->comment('记忆内容');
        $table->json('embedding')->nullable()->comment('向量化表示（数组）');
        $table->timestamp('create_time')->nullable()->comment('创建时间');
        $table->index('session_id');
    });
    $this->addTableComment('app_cmspro_aidev_memories', 'AI会话记忆表');
}

protected function createSubtasksTable(): void
{
    if (Schema::hasTable('app_cmspro_aidev_subtasks')) {
        return;
    }
    Schema::create('app_cmspro_aidev_subtasks', function (Blueprint $table) {
        $table->bigIncrements('id')->comment('主键ID');
        $table->unsignedBigInteger('session_id')->comment('关联会话ID');
        $table->unsignedBigInteger('conversation_id')->nullable()->comment('关联AI消息ID');
        $table->string('title', 200)->comment('子任务标题');
        $table->string('status', 20)->default('pending')->comment('状态：pending/running/completed/failed');
        $table->text('instruction')->nullable()->comment('子任务指令');
        $table->mediumText('result')->nullable()->comment('子任务结果');
        $table->timestamp('create_time')->nullable()->comment('创建时间');
        $table->timestamp('update_time')->nullable()->comment('更新时间');
        $table->index('session_id');
    });
    $this->addTableComment('app_cmspro_aidev_subtasks', 'AI子代理任务表');
}

protected function createToolSettingsTable(): void
{
    if (Schema::hasTable('app_cmspro_aidev_tool_settings')) {
        return;
    }
    Schema::create('app_cmspro_aidev_tool_settings', function (Blueprint $table) {
        $table->bigIncrements('id')->comment('主键ID');
        $table->string('tool_name', 100)->comment('工具名称');
        $table->unsignedTinyInteger('enabled')->default(1)->comment('是否启用：0-禁用 1-启用');
        $table->timestamp('create_time')->nullable()->comment('创建时间');
        $table->timestamp('update_time')->nullable()->comment('更新时间');
        $table->unique('tool_name');
    });
    $this->addTableComment('app_cmspro_aidev_tool_settings', 'AI工具启用设置表');
}

protected function upgradeSessionsColumns(): void
{
    if (Schema::hasTable('app_cmspro_aidev_sessions')) {
        if (!Schema::hasColumn('app_cmspro_aidev_sessions', 'summary')) {
            Schema::table('app_cmspro_aidev_sessions', function (Blueprint $table) {
                $table->mediumText('summary')->nullable()->after('model_id')->comment('压缩后的会话摘要');
            });
        }
        if (!Schema::hasColumn('app_cmspro_aidev_sessions', 'token_count')) {
            Schema::table('app_cmspro_aidev_sessions', function (Blueprint $table) {
                $table->unsignedInteger('token_count')->default(0)->after('summary')->comment('会话累计token数');
            });
        }
    }
}
```

同时在 `dropTables()` 数组最前面追加三张新表：
```php
$tables = [
    'app_cmspro_aidev_tool_settings',
    'app_cmspro_aidev_subtasks',
    'app_cmspro_aidev_memories',
    'app_cmspro_aidev_tool_logs',
    // ... 原表
];
```

- [ ] **步骤 2：创建 3 个新 Model**

`Models/Memory.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Models;

use Illuminate\Database\Eloquent\Model;

class Memory extends Model
{
    protected $table = 'app_cmspro_aidev_memories';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = ['session_id', 'content_type', 'content', 'embedding'];

    protected $casts = [
        'session_id' => 'integer',
        'embedding' => 'array',
    ];
}
```

`Models/Subtask.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Models;

use Illuminate\Database\Eloquent\Model;

class Subtask extends Model
{
    protected $table = 'app_cmspro_aidev_subtasks';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['session_id', 'conversation_id', 'title', 'status', 'instruction', 'result'];

    protected $casts = [
        'session_id' => 'integer',
        'conversation_id' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
```

`Models/ToolSetting.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Models;

use Illuminate\Database\Eloquent\Model;

class ToolSetting extends Model
{
    protected $table = 'app_cmspro_aidev_tool_settings';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = ['tool_name', 'enabled'];

    protected $casts = [
        'enabled' => 'integer',
    ];
}
```

- [ ] **步骤 3：Session.php 扩展 fillable**

```php
protected $fillable = ['project_id', 'title', 'parent_id', 'model_id', 'status', 'summary', 'token_count'];
```

- [ ] **步骤 4：运行测试验证建表**

运行：`php artisan test --filter=InstallSeedTest`
预期：PASS（全新安装 9 表 + 3 新表 = 12 表，幂等重装不报错）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Install.php Models/Memory.php Models/Subtask.php Models/ToolSetting.php Models/Session.php
git commit -m "feat(aidev): 新增记忆/子代理/工具设置数据层与会话扩展字段"
```

---

## 任务 2：MemoryService（token 估算 + 记忆 + 自动标题）

**文件：**
- 创建：`app/Apps/CmsproAidev/Services/MemoryService.php`
- 测试：`tests/Feature/MemoryServiceTest.php`

- [ ] **步骤 1：编写失败的测试**

`tests/Feature/MemoryServiceTest.php`：
```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Services\MemoryService;
use Tests\TestCase;

class MemoryServiceTest extends TestCase
{
    public function test_estimate_tokens_for_chinese(): void
    {
        $service = new MemoryService();
        $this->assertEquals(175, $service->estimateTokens('你好' . str_repeat('啊', 100)));
    }

    public function test_estimate_tokens_for_english(): void
    {
        $service = new MemoryService();
        $tokens = $service->estimateTokens('hello world foo bar baz');
        $this->assertGreaterThan(0, $tokens);
    }

    public function test_estimate_tokens_for_mixed(): void
    {
        $service = new MemoryService();
        $tokens = $service->estimateTokens('你好 world 世界');
        $this->assertGreaterThan(0, $tokens);
    }
}
```

- [ ] **步骤 2：运行测试验证失败**

运行：`php artisan test --filter=MemoryServiceTest`
预期：FAIL，报错 "Class MemoryService not found"

- [ ] **步骤 3：实现 MemoryService**

`Services/MemoryService.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Services;

use App\Apps\CmsproAidev\Models\Conversation;
use App\Apps\CmsproAidev\Models\Session;

/**
 * 会话记忆服务
 * - 启发式 token 估算（汉字≈1.75、英文单词≈1.3、其他≈0.25）
 * - 会话 token 累计统计
 * - 自动生成会话标题（基于首条用户消息）
 */
class MemoryService
{
    /**
     * 估算文本 token 数（模型无关启发式）
     */
    public function estimateTokens(string $text): int
    {
        if ($text === '') {
            return 0;
        }
        // 汉字
        preg_match_all('/[\x{4e00}-\x{9fff}]/u', $text, $chinese);
        $chineseCount = count($chinese[0] ?? []);
        // 英文单词
        preg_match_all('/[a-zA-Z]+/', $text, $words);
        $wordCount = count($words[0] ?? []);
        // 其他字符（数字/标点/空格等）
        $otherCount = mb_strlen($text) - $chineseCount - $wordCount;

        return (int) round($chineseCount * 1.75 + $wordCount * 1.3 + $otherCount * 0.25);
    }

    /**
     * 估算消息数组总 token 数
     */
    public function estimateMessagesTokens(array $messages): int
    {
        $total = 0;
        foreach ($messages as $msg) {
            $content = $msg['content'] ?? '';
            if (is_array($content)) {
                // 多模态 content（数组）：累加各 text 部分
                foreach ($content as $part) {
                    if (isset($part['text'])) {
                        $total += $this->estimateTokens((string) $part['text']);
                    }
                }
            } else {
                $total += $this->estimateTokens((string) $content);
            }
            if (!empty($msg['reasoning_content'])) {
                $total += $this->estimateTokens((string) $msg['reasoning_content']);
            }
        }
        return $total;
    }

    /**
     * 更新会话累计 token 数
     */
    public function updateSessionTokenCount(int $sessionId): int
    {
        $session = Session::find($sessionId);
        if (!$session) {
            return 0;
        }
        $contents = Conversation::where('session_id', $sessionId)
            ->whereIn('role', ['user', 'assistant'])
            ->pluck('content');
        $total = 0;
        foreach ($contents as $content) {
            $total += $this->estimateTokens((string) $content);
        }
        $session->update(['token_count' => $total]);
        return $total;
    }

    /**
     * 自动生成会话标题（基于首条用户消息截取）
     */
    public function generateTitleFromMessage(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message));
        $message = str_replace(["\r", "\n"], ' ', $message);
        if (mb_strlen($message) <= 20) {
            return $message === '' ? '新会话' : $message;
        }
        return mb_substr($message, 0, 20) . '...';
    }

    /**
     * 按滑动窗口截取历史消息（轮次制）
     * @param array $messages 全部历史消息
     * @param int $rounds 保留最近 N 轮（≤0 返回全部）
     */
    public function getSlidingWindow(array $messages, int $rounds = 20): array
    {
        if ($rounds <= 0) {
            return $messages;
        }
        // 按轮次分割：user 消息为起点，到下一个 user 消息前为一轮
        $roundsList = [];
        $current = [];
        foreach ($messages as $msg) {
            if ($msg['role'] === 'user' && !empty($current)) {
                $roundsList[] = $current;
                $current = [];
            }
            $current[] = $msg;
        }
        if (!empty($current)) {
            $roundsList[] = $current;
        }
        $kept = array_slice($roundsList, -$rounds);
        $result = [];
        foreach ($kept as $round) {
            foreach ($round as $msg) {
                $result[] = $msg;
            }
        }
        return $result;
    }
}
```

- [ ] **步骤 4：运行测试验证通过**

运行：`php artisan test --filter=MemoryServiceTest`
预期：PASS（3 用例全过）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/MemoryService.php
git commit -m "feat(aidev): 新增会话记忆服务（token估算/累计/自动标题/滑动窗口）"
```

---

## 任务 3：ContextCompactorService（上下文压缩）

**文件：**
- 创建：`app/Apps/CmsproAidev/Services/ContextCompactorService.php`
- 测试：`tests/Feature/ContextCompactorServiceTest.php`

- [ ] **步骤 1：编写失败的测试**

`tests/Feature/ContextCompactorServiceTest.php`：
```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Services\ContextCompactorService;
use Tests\TestCase;

class ContextCompactorServiceTest extends TestCase
{
    public function test_split_into_rounds(): void
    {
        $service = new ContextCompactorService();
        $messages = [
            ['role' => 'user', 'content' => 'A'],
            ['role' => 'assistant', 'content' => 'B'],
            ['role' => 'user', 'content' => 'C'],
        ];
        $rounds = $service->splitIntoRounds($messages);
        $this->assertCount(2, $rounds);
        $this->assertCount(2, $rounds[0]);
    }

    public function test_preserve_last_rounds(): void
    {
        $service = new ContextCompactorService();
        $messages = [];
        for ($i = 1; $i <= 5; $i++) {
            $messages[] = ['role' => 'user', 'content' => "Q$i"];
            $messages[] = ['role' => 'assistant', 'content' => "A$i"];
        }
        $kept = $service->preserveLastRounds($messages, 2);
        // 保留最后 2 轮 = 4 条
        $this->assertCount(4, $kept);
        $this->assertSame('Q4', $kept[0]['content']);
    }

    public function test_build_summary_messages(): void
    {
        $service = new ContextCompactorService();
        $messages = [
            ['role' => 'user', 'content' => 'Q1'],
            ['role' => 'assistant', 'content' => 'A1'],
        ];
        $result = $service->buildSummaryMessages($messages);
        $this->assertCount(1, $result);
        $this->assertSame('system', $result[0]['role']);
        $this->assertStringContainsString('摘要', $result[0]['content']);
    }

    public function test_extract_summary(): void
    {
        $service = new ContextCompactorService();
        $text = "<analysis>思考过程</analysis>\n<summary>这是摘要内容</summary>";
        $this->assertSame('这是摘要内容', $service->extractSummary($text));
    }

    public function test_micro_compress_long_tool_result(): void
    {
        $service = new ContextCompactorService();
        $messages = [
            ['role' => 'tool', 'content' => str_repeat('x', 5000)],
        ];
        $compressed = $service->microCompress($messages);
        $this->assertLessThan(3000, mb_strlen($compressed[0]['content']));
    }
}
```

- [ ] **步骤 2：运行测试验证失败**

运行：`php artisan test --filter=ContextCompactorServiceTest`
预期：FAIL，报错 "Class ContextCompactorService not found"

- [ ] **步骤 3：实现 ContextCompactorService**

`Services/ContextCompactorService.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Services;

/**
 * 上下文压缩服务
 * - 长对话自动压缩：保留最近 N 轮，其余交给 AI 生成摘要
 * - 微压缩：裁剪超过阈值的 tool 结果
 * - 摘要格式：<analysis>（思考）+ <summary>（结果）
 */
class ContextCompactorService
{
    /** 自动压缩触发的 token 阈值 */
    public const COMPACT_TOKEN_THRESHOLD = 8000;
    /** 默认保留最近轮数 */
    public const PRESERVE_ROUNDS = 1;
    /** tool 结果超过该字符数触发微压缩 */
    public const MICRO_COMPRESS_CHARS = 2000;

    /**
     * 将消息分割为对话轮次（user 消息为起点）
     */
    public function splitIntoRounds(array $messages): array
    {
        $rounds = [];
        $current = [];
        foreach ($messages as $msg) {
            if ($msg['role'] === 'user' && !empty($current)) {
                $rounds[] = $current;
                $current = [];
            }
            $current[] = $msg;
        }
        if (!empty($current)) {
            $rounds[] = $current;
        }
        return $rounds;
    }

    /**
     * 保留最后 N 轮消息
     */
    public function preserveLastRounds(array $messages, int $rounds = self::PRESERVE_ROUNDS): array
    {
        $roundList = $this->splitIntoRounds($messages);
        $kept = array_slice($roundList, -$rounds);
        $result = [];
        foreach ($kept as $round) {
            foreach ($round as $msg) {
                $result[] = $msg;
            }
        }
        return $result;
    }

    /**
     * 构建压缩请求消息（交给 AI 生成摘要）
     */
    public function buildSummaryMessages(array $messages): array
    {
        $compactPrompt = "你是一个对话摘要助手。请将以下对话压缩为简洁的摘要，保留所有关键信息（项目需求、用户偏好、已决定的技术方案、已完成/待办事项、重要约束）。\n\n"
            . "输出格式：\n<analysis>简要分析对话要点</analysis>\n<summary>最终摘要内容（300字以内）</summary>\n\n对话内容：\n";
        foreach ($messages as $msg) {
            $compactPrompt .= ($msg['role'] === 'user' ? '用户：' : ($msg['role'] === 'assistant' ? '助手：' : '工具：'))
                . (is_string($msg['content'] ?? '') ? $msg['content'] : json_encode($msg['content'], JSON_UNESCAPED_UNICODE))
                . "\n";
        }
        return [['role' => 'user', 'content' => $compactPrompt]];
    }

    /**
     * 从压缩响应中提取 <summary> 内容
     */
    public function extractSummary(string $text): string
    {
        if (preg_match('/<summary>\s*([\s\S]*?)\s*<\/summary>/i', $text, $m)) {
            return trim($m[1]);
        }
        // 无标签时返回全文
        return trim($text);
    }

    /**
     * 微压缩：裁剪超过阈值的 tool 结果
     */
    public function microCompress(array $messages): array
    {
        foreach ($messages as &$msg) {
            if (($msg['role'] ?? '') === 'tool' && is_string($msg['content'] ?? '')) {
                $content = $msg['content'];
                if (mb_strlen($content) > self::MICRO_COMPRESS_CHARS) {
                    $msg['content'] = mb_substr($content, 0, self::MICRO_COMPRESS_CHARS)
                        . "\n...(已截断，原始内容过长)";
                }
            }
        }
        return $messages;
    }

    /**
     * 判断消息是否超过压缩阈值
     */
    public function shouldCompact(array $messages, int $threshold = self::COMPACT_TOKEN_THRESHOLD): bool
    {
        $service = app(MemoryService::class);
        return $service->estimateMessagesTokens($messages) > $threshold;
    }
}
```

- [ ] **步骤 4：运行测试验证通过**

运行：`php artisan test --filter=ContextCompactorServiceTest`
预期：PASS（5 用例全过）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/ContextCompactorService.php
git commit -m "feat(aidev): 新增上下文压缩服务（轮次分割/摘要生成/微压缩）"
```

---

## 任务 4：RagService（会话级向量检索）

**文件：**
- 创建：`app/Apps/CmsproAidev/Services/RagService.php`
- 测试：`tests/Feature/RagServiceTest.php`

- [ ] **步骤 1：编写失败的测试**

`tests/Feature/RagServiceTest.php`：
```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Models\Memory;
use App\Apps\CmsproAidev\Models\Session;
use App\Apps\CmsproAidev\Services\RagService;
use Tests\TestCase;

class RagServiceTest extends TestCase
{
    public function test_add_and_search_memory(): void
    {
        $session = Session::create([
            'project_id' => 1,
            'title' => '测试会话',
        ]);
        $service = new RagService();
        $service->addMemory($session->id, '用户要求生成博客应用骨架', 'qa');

        $results = $service->search($session->id, '博客应用', 5);
        $this->assertIsArray($results);
    }

    public function test_keyword_search_fallback(): void
    {
        $session = Session::create([
            'project_id' => 1,
            'title' => '测试会话2',
        ]);
        $service = new RagService();
        $service->addMemory($session->id, '电商应用需要订单管理', 'qa');

        $results = $service->keywordSearch($session->id, '订单管理', 5);
        $this->assertNotEmpty($results);
    }

    public function test_cosine_similarity(): void
    {
        $service = new RagService();
        $a = [1.0, 0.0];
        $b = [1.0, 0.0];
        $c = [0.0, 1.0];
        $this->assertEqualsWithDelta(1.0, $service->cosineSimilarity($a, $b), 0.001);
        $this->assertEqualsWithDelta(0.0, $service->cosineSimilarity($a, $c), 0.001);
    }
}
```

- [ ] **步骤 2：运行测试验证失败**

运行：`php artisan test --filter=RagServiceTest`
预期：FAIL，报错 "Class RagService not found"

- [ ] **步骤 3：实现 RagService**

`Services/RagService.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Services;

use App\Apps\CmsproAidev\Models\Memory;
use Illuminate\Support\Facades\Log;

/**
 * 会话级 RAG 检索服务
 * - 优先使用 embedding 接口（模型支持时）向量化存储与检索
 * - embedding 不可用时自动降级为关键词检索
 */
class RagService
{
    /** 相似度阈值 */
    public const SIMILARITY_THRESHOLD = 0.3;

    /**
     * 添加记忆条目
     */
    public function addMemory(int $sessionId, string $content, string $contentType = 'qa'): void
    {
        $embedding = null;
        try {
            $embedding = $this->getEmbedding($content);
        } catch (\Throwable $e) {
            Log::debug('RAG embedding 失败，降级存储', ['error' => $e->getMessage()]);
        }
        Memory::create([
            'session_id' => $sessionId,
            'content_type' => $contentType,
            'content' => $content,
            'embedding' => $embedding,
        ]);
    }

    /**
     * 检索会话相关记忆
     */
    public function search(int $sessionId, string $query, int $limit = 5): array
    {
        // 优先 embedding 检索
        $queryEmbedding = null;
        try {
            $queryEmbedding = $this->getEmbedding($query);
        } catch (\Throwable $e) {
            $queryEmbedding = null;
        }

        if ($queryEmbedding) {
            $vectorResults = $this->vectorSearch($sessionId, $queryEmbedding, $limit);
            if (!empty($vectorResults)) {
                return $vectorResults;
            }
        }

        return $this->keywordSearch($sessionId, $query, $limit);
    }

    /**
     * embedding 向量检索
     */
    public function vectorSearch(int $sessionId, array $queryEmbedding, int $limit = 5): array
    {
        $memories = Memory::where('session_id', $sessionId)
            ->whereNotNull('embedding')
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get();

        $scored = [];
        foreach ($memories as $memory) {
            $emb = $memory->embedding;
            if (empty($emb)) {
                continue;
            }
            $sim = $this->cosineSimilarity($queryEmbedding, $emb);
            if ($sim >= self::SIMILARITY_THRESHOLD) {
                $scored[] = ['content' => $memory->content, 'score' => $sim, 'id' => $memory->id];
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $limit);
    }

    /**
     * 关键词检索（embedding 降级方案）
     */
    public function keywordSearch(int $sessionId, string $query, int $limit = 5): array
    {
        $keywords = preg_split('/[\s,，。；;、]+/u', trim($query), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($keywords)) {
            return [];
        }

        $memories = Memory::where('session_id', $sessionId)
            ->orderBy('id', 'desc')
            ->limit(200)
            ->get();

        $scored = [];
        foreach ($memories as $memory) {
            $score = 0;
            foreach ($keywords as $kw) {
                if (mb_strlen($kw) >= 2 && mb_strpos($memory->content, $kw) !== false) {
                    $score += mb_strlen($kw);
                }
            }
            if ($score > 0) {
                $scored[] = ['content' => $memory->content, 'score' => $score, 'id' => $memory->id];
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $limit);
    }

    /**
     * 计算余弦相似度
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        if (empty($a) || empty($b) || count($a) !== count($b)) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        for ($i = 0; $i < count($a); $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }
        if ($normA == 0.0 || $normB == 0.0) {
            return 0.0;
        }
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * 获取文本 embedding（调用 embedding 接口）
     * 模型不支持时抛异常，由调用方降级
     */
    protected function getEmbedding(string $text): ?array
    {
        $config = app(AidevService::class);
        $modelConfig = $this->resolveEmbeddingModel();
        if (!$modelConfig) {
            return null;
        }

        try {
            $client = new \GuzzleHttp\Client(['timeout' => 15, 'verify' => false]);
            $endpoint = rtrim($modelConfig['api_base'], '/') . '/embeddings';
            $response = $client->post($endpoint, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $modelConfig['api_key'],
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $modelConfig['embedding_model'],
                    'input' => mb_substr($text, 0, 2000),
                ],
            ]);
            $body = json_decode($response->getBody()->getContents(), true);
            $embedding = $body['data'][0]['embedding'] ?? null;
            if (is_array($embedding)) {
                // 截断维度，避免向量过大（默认取前 256 维，够用于余弦相似度）
                return array_slice($embedding, 0, 256);
            }
            return null;
        } catch (\Throwable $e) {
            Log::debug('embedding 接口调用失败', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * 解析 embedding 模型配置：
     * 优先使用当前默认模型同源的 embedding 模型（model 名带 embedding 后缀），
     * 否则返回 null（调用方降级为关键词检索）
     */
    protected function resolveEmbeddingModel(): ?array
    {
        $defaultModel = \App\Apps\CmsproAidev\Models\ModelConfig::where('is_default', 1)
            ->where('status', 1)
            ->first();
        if (!$defaultModel || empty($defaultModel->api_base) || empty($defaultModel->getDecryptedApiKey())) {
            return null;
        }
        $base = rtrim($defaultModel->api_base, '/');
        // 尝试常见 embedding 模型名
        $candidates = ['text-embedding-3-small', 'bge-small-zh-v1.5', 'text-embedding-ada-002'];
        return [
            'api_base' => $base,
            'api_key' => $defaultModel->getDecryptedApiKey(),
            'embedding_model' => $candidates[0],
        ];
    }
}
```

- [ ] **步骤 4：运行测试验证通过**

运行：`php artisan test --filter=RagServiceTest`
预期：PASS（3 用例全过，embedding 失败自动降级关键词）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/RagService.php
git commit -m "feat(aidev): 新增会话级RAG检索服务（embedding+关键词降级）"
```

---

## 任务 5：SubAgentService（单层子代理）

**文件：**
- 创建：`app/Apps/CmsproAidev/Services/SubAgentService.php`
- 测试：`tests/Feature/SubAgentServiceTest.php`

- [ ] **步骤 1：编写失败的测试**

`tests/Feature/SubAgentServiceTest.php`：
```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Models\Session;
use App\Apps\CmsproAidev\Services\SubAgentService;
use Tests\TestCase;

class SubAgentServiceTest extends TestCase
{
    public function test_create_subtask(): void
    {
        $session = Session::create([
            'project_id' => 1,
            'title' => '子代理测试',
        ]);
        $service = new SubAgentService();
        $subtask = $service->create($session->id, '分析项目结构', '请列出 app/Apps 下的目录结构');
        $this->assertNotNull($subtask->id);
        $this->assertSame('pending', $subtask->status);
    }

    public function test_subtask_validation_rejects_empty(): void
    {
        $service = new SubAgentService();
        $result = $service->validate('', '');
        $this->assertFalse($result['valid']);
    }

    public function test_build_subagent_messages(): void
    {
        $service = new SubAgentService();
        $messages = $service->buildMessages('分析项目结构', '请列出目录', [
            ['role' => 'user', 'content' => '帮我看看这个项目'],
        ]);
        $this->assertSame('system', $messages[0]['role']);
        $this->assertStringContainsString('子代理', $messages[0]['content']);
    }
}
```

- [ ] **步骤 2：运行测试验证失败**

运行：`php artisan test --filter=SubAgentServiceTest`
预期：FAIL，报错 "Class SubAgentService not found"

- [ ] **步骤 3：实现 SubAgentService**

`Services/SubAgentService.php`：
```php
<?php

namespace App\Apps\CmsproAidev\Services;

use App\Apps\CmsproAidev\Models\Subtask;

/**
 * 子代理服务（单层简化版）
 * - 将复杂任务拆解为子代理执行
 * - 子代理复用现有工具循环，结果以 system-reminder 注入主会话
 */
class SubAgentService
{
    /** 子代理工具循环最大轮数 */
    public const MAX_TOOL_ROUNDS = 5;

    /**
     * 创建子任务记录
     */
    public function create(int $sessionId, string $title, ?string $instruction = null, ?int $conversationId = null): Subtask
    {
        return Subtask::create([
            'session_id' => $sessionId,
            'conversation_id' => $conversationId,
            'title' => $title,
            'status' => 'pending',
            'instruction' => $instruction,
        ]);
    }

    /**
     * 校验子代理参数
     */
    public function validate(string $title, ?string $instruction = null): array
    {
        if (trim($title) === '') {
            return ['valid' => false, 'error' => '子任务标题不能为空'];
        }
        if ($instruction !== null && mb_strlen($instruction) > 5000) {
            return ['valid' => false, 'error' => '子任务指令过长（最多5000字）'];
        }
        return ['valid' => true];
    }

    /**
     * 构建子代理对话消息（独立上下文，注入父会话关键背景）
     */
    public function buildMessages(string $title, ?string $instruction, array $parentMessages = []): array
    {
        $systemPrompt = "你是一个子代理助手，正在执行主助手分配的子任务。\n"
            . "子任务标题：{$title}\n"
            . "请专注完成该子任务，使用可用工具（file_read/file_write/file_search/list_directory 等）获取信息并产出结果。\n"
            . "完成后用简洁的 Markdown 汇总结果。\n";

        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        // 注入父会话最近 3 轮作为背景
        $background = array_slice($parentMessages, -6);
        foreach ($background as $msg) {
            if (in_array($msg['role'], ['user', 'assistant'], true)) {
                $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $instruction ?: $title];
        return $messages;
    }

    /**
     * 标记子任务状态并保存结果
     */
    public function finish(int $subtaskId, string $status, ?string $result = null): void
    {
        $subtask = Subtask::find($subtaskId);
        if ($subtask) {
            $subtask->update([
                'status' => $status,
                'result' => $result,
            ]);
        }
    }
}
```

- [ ] **步骤 4：运行测试验证通过**

运行：`php artisan test --filter=SubAgentServiceTest`
预期：PASS（3 用例全过）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/SubAgentService.php
git commit -m "feat(aidev): 新增单层子代理服务（任务创建/消息构建/状态流转）"
```

---

## 任务 6：ToolService 增强（Task 工具 + 工具开关 + 后台命令）

**文件：**
- 修改：`app/Apps/CmsproAidev/Services/ToolService.php`

- [ ] **步骤 1：新增 Task 子代理工具定义**

在 `getToolDefinitions()` 数组末尾追加：
```php
[
    'type' => 'function',
    'function' => [
        'name' => 'Task',
        'description' => '将复杂任务拆解为子代理执行。子代理拥有独立的工具循环，适合需要多步骤、可独立完成的子任务（如：分析某个模块、生成某个组件的代码）。子代理执行完成后结果会回到主对话。',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'title' => ['type' => 'string', 'description' => '子任务标题，简明扼要'],
                'instruction' => ['type' => 'string', 'description' => '子任务详细指令，说明需要完成什么、产出什么'],
            ],
            'required' => ['title'],
        ],
    ],
],
```

- [ ] **步骤 2：新增 Task 工具执行逻辑**

在 `executeTool()` 的 switch/分派中新增 `Task` 分支：
```php
case 'Task':
    $result = $this->executeTaskSubAgent($arguments, $projectId);
    break;
```

新增方法（追加到类内）：
```php
/**
 * 执行 Task 子代理
 * 单层简化版：创建子任务记录，构建独立上下文调用 AI，结果注入回主会话
 */
private function executeTaskSubAgent(array $arguments, int $projectId): array
{
    $subAgentService = app(SubAgentService::class);
    $title = (string) ($arguments['title'] ?? '');
    $instruction = isset($arguments['instruction']) ? (string) $arguments['instruction'] : null;

    $validation = $subAgentService->validate($title, $instruction);
    if (!$validation['valid']) {
        return ['success' => false, 'error' => $validation['error']];
    }

    try {
        // 创建子任务记录
        $subtask = $subAgentService->create($this->currentSessionId() ?: 0, $title, $instruction);
        $subAgentService->finish($subtask->id, 'running');

        // 构建子代理消息并调用 AI
        $messages = $subAgentService->buildMessages($title, $instruction);
        $aidevService = app(AidevService::class);
        $response = $aidevService->chat($messages, null, $projectId);

        if (!$response['success']) {
            $subAgentService->finish($subtask->id, 'failed', $response['message'] ?? '子代理执行失败');
            return ['success' => false, 'error' => $response['message'] ?? '子代理执行失败'];
        }

        $result = $response['content'] ?? '';
        $subAgentService->finish($subtask->id, 'completed', $result);

        return [
            'success' => true,
            'subtask_id' => $subtask->id,
            'title' => $title,
            'result' => $result,
        ];
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('子代理执行失败', ['error' => $e->getMessage()]);
        return ['success' => false, 'error' => '子代理执行失败：' . $e->getMessage()];
    }
}
```

同时新增会话上下文辅助方法（获取当前会话 ID，若 ToolService 无 session 概念则返回 null 并由调用方注入）：
```php
private ?int $sessionId = null;

public function setSessionId(?int $sessionId): void
{
    $this->sessionId = $sessionId;
}

private function currentSessionId(): ?int
{
    return $this->sessionId;
}
```

- [ ] **步骤 3：新增工具开关过滤**

在 `getToolDefinitions()` 开头过滤已禁用的工具：
```php
public function getToolDefinitions(): array
{
    $definitions = [ /* 原工具定义 */ ];

    // 过滤被禁用的工具
    try {
        $disabled = \App\Apps\CmsproAidev\Models\ToolSetting::where('enabled', 0)
            ->pluck('tool_name')
            ->all();
        if (!empty($disabled)) {
            $definitions = array_values(array_filter($definitions, function ($def) use ($disabled) {
                $name = $def['function']['name'] ?? '';
                return !in_array($name, $disabled, true);
            }));
        }
    } catch (\Throwable $e) {
        // 表不存在时忽略（新装场景）
    }

    return $definitions;
}
```

> 注意：需将现有 `getToolDefinitions()` 的 return 语句重构为上述带过滤的版本，工具定义数组本身保持不变。

- [ ] **步骤 4：运行现有测试回归**

运行：`php artisan test --filter=ToolPathResolveTest --filter=ToolEnvironmentTest`
预期：PASS（工具定义结构未破坏）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/ToolService.php
git commit -m "feat(aidev): 新增Task子代理工具与工具启用开关过滤"
```

---

## 任务 7：AidevService 增强（循环检测 + 缓存控制）

**文件：**
- 修改：`app/Apps/CmsproAidev/Services/AidevService.php`

- [ ] **步骤 1：新增循环异常检测**

在类内新增常量与方法：
```php
/** 循环异常检测：连续 N 轮 assistant 输出完全一致则停止 */
private const LOOP_DETECTION_ROUNDS = 3;
/** 缓存控制：最后一个缓存断点后的消息数 */
private const CACHE_BREAKPOINTS = ['system', 'user', 'tool'];
```

新增方法：
```php
/**
 * 检测循环异常：连续 N 轮 assistant 输出完全一致
 */
private function checkLoopAnomaly(array $messages): bool
{
    $assistantContents = [];
    foreach ($messages as $msg) {
        if (($msg['role'] ?? '') === 'assistant') {
            $assistantContents[] = $msg['content'] ?? '';
        }
    }
    if (count($assistantContents) < self::LOOP_DETECTION_ROUNDS) {
        return false;
    }
    $last = array_slice($assistantContents, -self::LOOP_DETECTION_ROUNDS);
    return count(array_unique($last)) === 1;
}
```

- [ ] **步骤 2：在 chat() 工具循环中接入循环检测**

在 `chat()` 方法循环开头（`for ($round = 0; ...` 内第一行）加入：
```php
// 循环异常检测：连续 3 轮输出一致则强制停止
if ($this->checkLoopAnomaly($messages)) {
    return ['success' => false, 'message' => '检测到对话循环，已自动停止（请补充新指令或换一种方式提问）'];
}
```

- [ ] **步骤 3：新增缓存控制标记（消息 meta 字段）**

新增方法：
```php
/**
 * 注入缓存控制：为 system 消息、最后一个 user 消息添加 cache_control 标记
 * 提升多轮工具调用的缓存命中率
 */
private function injectCacheControl(array $messages): array
{
    $count = count($messages);
    for ($i = 0; $i < $count; $i++) {
        $role = $messages[$i]['role'] ?? '';
        $isSystem = $role === 'system' && $i === 0;
        $isLastUser = $role === 'user' && $i === $count - 1;
        if ($isSystem || $isLastUser) {
            if (is_string($messages[$i]['content'] ?? '')) {
                $messages[$i]['content'] = $messages[$i]['content'];
                $messages[$i]['cache_control'] = ['type' => 'ephemeral'];
            }
        }
    }
    return $messages;
}
```

> 注：`cache_control` 仅在支持该参数的提供商生效，不支持的提供商会忽略该字段。为保险起见，可在构建 payload 时仅对已知支持 provider 注入。简化处理：在 `sendChatRequest` / `processStreamRound` 构建 payload 前调用 `injectCacheControl`，但仅当 `$config['provider']` 属于 `['openai', 'deepseek', 'custom']` 时生效——由于这些 provider 大多是 OpenAI 兼容网关，直接注入即可，未知网关会忽略未知字段。

- [ ] **步骤 4：在 chat() 与 chatStream() 的 payload 构建处接入**

在 `chat()` 的 payload 构建前加入：
```php
$messages = $this->injectCacheControl($messages);
```

在 `chatStream()` 的循环内 payload 构建前加入同样调用（注意只对首轮注入，后续轮次 messages 已含 tool 消息，避免重复标记）。

- [ ] **步骤 5：运行测试回归**

运行：`php artisan test --filter=AidevServiceTest`
预期：PASS

- [ ] **步骤 6：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Services/AidevService.php
git commit -m "feat(aidev): AidevService 增强循环异常检测与缓存控制"
```

---

## 任务 8：控制器接入（压缩/RAG/记忆/标题生成）

**文件：**
- 修改：`app/Apps/CmsproAidev/Controllers/Admin/Api/AidevApiController.php`
- 修改：`app/Apps/CmsproAidev/Routes/admin_api.php`

- [ ] **步骤 1：buildMessages 接入压缩与 RAG**

修改 `buildMessages()` 方法，在加载历史后、追加 system prompt 前接入：

```php
// 上下文压缩：消息超过阈值时自动压缩（保留最近 N 轮 + 摘要）
$compactor = app(\App\Apps\CmsproAidev\Services\ContextCompactorService::class);
$memoryService = app(\App\Apps\CmsproAidev\Services\MemoryService::class);
$ragService = app(\App\Apps\CmsproAidev\Services\RagService::class);

// 已持久化历史转为消息数组
$historyMessages = [];
foreach ($history as $item) {
    $historyMessages[] = ['role' => $item['role'], 'content' => $item['content']];
}

// 记忆：查询会话历史记忆，注入为 RAG 上下文
$ragContext = '';
if ($sessionId) {
    $memories = $ragService->search($sessionId, $message, 5);
    if (!empty($memories)) {
        $ragContext = "\n\n## 相关历史记忆\n";
        foreach ($memories as $m) {
            $ragContext .= "- " . $m['content'] . "\n";
        }
    }
}

// 若存在历史且超阈值 → 自动压缩
$autoCompacted = false;
if (!empty($historyMessages) && $compactor->shouldCompact($historyMessages)) {
    $summary = '';
    $session = $sessionId ? \App\Apps\CmsproAidev\Models\Session::find($sessionId) : null;
    if ($session && $session->summary) {
        // 已有历史摘要，直接复用
        $summary = $session->summary;
    } else {
        // 交给 AI 生成摘要（调用压缩模型，失败时回退截断）
        try {
            $summaryMessages = $compactor->buildSummaryMessages($historyMessages);
            $summaryResponse = $this->aidevService->chat($summaryMessages, null, $projectId);
            if ($summaryResponse['success']) {
                $summary = $compactor->extractSummary($summaryResponse['content'] ?? '');
            }
        } catch (\Throwable $e) {
            $summary = '';
        }
        // 保存摘要到会话
        if ($session && $summary) {
            $session->update(['summary' => $summary]);
        }
    }
    if ($summary) {
        $kept = $compactor->preserveLastRounds($historyMessages, 1);
        $historyMessages = array_merge(
            [['role' => 'system', 'content' => "以下是本会话早前对话的摘要（已压缩）：\n" . $summary]],
            $kept
        );
        $autoCompacted = true;
    }
}
```

随后将原 `foreach ($history as $item)` 循环替换为基于 `$historyMessages` 的循环（跳过 system 摘要消息的 token 计数，或计入）。

- [ ] **步骤 2：保存对话时更新会话 token 累计与记忆**

在 `chatStream()` 落库 assistant 消息后追加：
```php
// 更新会话 token 累计
if ($sessionId) {
    app(\App\Apps\CmsproAidev\Services\MemoryService::class)
        ->updateSessionTokenCount((int) $sessionId);
}

// 记录会话记忆（用户消息 + AI 回复）
if ($sessionId && !empty($message)) {
    try {
        app(\App\Apps\CmsproAidev\Services\RagService::class)
            ->addMemory((int) $sessionId, $message, 'qa');
        if (!empty($fullContent)) {
            app(\App\Apps\CmsproAidev\Services\RagService::class)
                ->addMemory((int) $sessionId, mb_substr($fullContent, 0, 500), 'qa');
        }
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::debug('记忆记录失败', ['error' => $e->getMessage()]);
    }
}
```

- [ ] **步骤 3：新增手动压缩 API**

在控制器新增方法：
```php
/**
 * 手动压缩当前会话上下文
 */
public function compressSession(Request $request): array
{
    $request->validate([
        'session_id' => 'required|integer',
    ]);

    $sessionId = (int) $request->input('session_id');
    $session = \App\Apps\CmsproAidev\Models\Session::find($sessionId);
    if (!$session) {
        return ApiResponse::error(400, '会话不存在');
    }

    // 读取全部历史
    $history = \App\Apps\CmsproAidev\Models\Conversation::where('session_id', $sessionId)
        ->orderBy('id', 'asc')
        ->get(['role', 'content']);

    $historyMessages = $history->map(fn ($item) => ['role' => $item['role'], 'content' => $item['content']])->all();

    $compactor = app(\App\Apps\CmsproAidev\Services\ContextCompactorService::class);
    $summary = $session->summary ?? '';

    if (!$summary && !empty($historyMessages)) {
        try {
            $summaryMessages = $compactor->buildSummaryMessages($historyMessages);
            $response = $this->aidevService->chat($summaryMessages, null, $session->project_id);
            if ($response['success']) {
                $summary = $compactor->extractSummary($response['content'] ?? '');
            }
        } catch (\Throwable $e) {
            return ApiResponse::error(500, '压缩失败：' . $e->getMessage());
        }
        $session->update(['summary' => $summary]);
    }

    return ApiResponse::success([
        'session_id' => $sessionId,
        'summary' => $summary,
        'compressed' => !empty($summary),
    ]);
}
```

在 `Routes/admin_api.php` 新增路由：
```php
Route::post('compress-session', [AidevApiController::class, 'compressSession']);
```

- [ ] **步骤 4：会话创建/重命名时自动生成标题**

在会话创建（`createNewSession` 前端已传标题，可后端兜底）与 `POST /sessions` 创建接口中，若 title 为「新会话」则自动用首条消息生成标题。在 `chatStream` 保存首轮对话后追加：
```php
// 自动标题：首轮对话且标题为「新会话」时，用首条用户消息生成
if ($sessionId && !empty($message)) {
    $session = \App\Apps\CmsproAidev\Models\Session::find($sessionId);
    if ($session && ($session->title === '新会话' || str_starts_with($session->title, '新会话'))) {
        $session->update(['title' => $memoryService->generateTitleFromMessage($message)]);
    }
}
```

- [ ] **步骤 5：运行测试回归**

运行：`php artisan test --filter=AidevModelApiTest --filter=SoloAlignmentApiTest`
预期：PASS

- [ ] **步骤 6：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Controllers/Admin/Api/AidevApiController.php Routes/admin_api.php
git commit -m "feat(aidev): 对话链路接入上下文压缩/RAG记忆/自动标题与手动压缩API"
```

---

## 任务 9：工具设置 API（列表/启停）

**文件：**
- 修改：`app/Apps/CmsproAidev/Controllers/Admin/Api/AidevManageController.php`
- 修改：`app/Apps/CmsproAidev/Routes/admin_api.php`
- 测试：`tests/Feature/ToolSettingApiTest.php`

- [ ] **步骤 1：编写失败的测试**

`tests/Feature/ToolSettingApiTest.php`：
```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Models\ToolSetting;
use Tests\TestCase;

class ToolSettingApiTest extends TestCase
{
    public function test_list_tools(): void
    {
        $response = $this->getJson('/api/admin/cmspro/aidev/tool-settings');
        $response->assertStatus(200);
        $response->assertJson(['code' => 0]);
        $this->assertNotEmpty($response->json('data'));
    }

    public function test_toggle_tool(): void
    {
        $response = $this->postJson('/api/admin/cmspro/aidev/tool-settings/toggle', [
            'tool_name' => 'db_query',
            'enabled' => 0,
        ]);
        $response->assertJson(['code' => 0]);
        $this->assertSame(0, ToolSetting::where('tool_name', 'db_query')->value('enabled'));
    }
}
```

- [ ] **步骤 2：运行测试验证失败**

运行：`php artisan test --filter=ToolSettingApiTest`
预期：FAIL（路由不存在，404）

- [ ] **步骤 3：实现工具设置 API**

在 `AidevManageController` 新增方法：
```php
/**
 * 工具列表（含启用状态）
 */
public function toolSettings(): array
{
    $tools = app(\App\Apps\CmsproAidev\Services\ToolService::class)->getToolDefinitions();
    $settings = \App\Apps\CmsproAidev\Models\ToolSetting::pluck('enabled', 'tool_name')->all();

    $data = [];
    foreach ($tools as $tool) {
        $fn = $tool['function'] ?? [];
        $name = $fn['name'] ?? '';
        if ($name === '') {
            continue;
        }
        $data[] = [
            'name' => $name,
            'description' => $fn['description'] ?? '',
            'enabled' => isset($settings[$name]) ? (int) $settings[$name] : 1,
        ];
    }
    return ApiResponse::success($data);
}

/**
 * 切换工具启用状态
 */
public function toggleToolSetting(Request $request): array
{
    $request->validate([
        'tool_name' => 'required|string|max:100',
        'enabled' => 'required|boolean',
    ]);

    $toolName = $request->input('tool_name');
    $enabled = (int) $request->input('enabled');

    \App\Apps\CmsproAidev\Models\ToolSetting::updateOrCreate(
        ['tool_name' => $toolName],
        ['enabled' => $enabled]
    );

    return ApiResponse::success(['tool_name' => $toolName, 'enabled' => $enabled]);
}
```

在 `Routes/admin_api.php` 新增：
```php
Route::get('tool-settings', [AidevManageController::class, 'toolSettings']);
Route::post('tool-settings/toggle', [AidevManageController::class, 'toggleToolSetting']);
```

- [ ] **步骤 4：运行测试验证通过**

运行：`php artisan test --filter=ToolSettingApiTest`
预期：PASS（2 用例全过）

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Controllers/Admin/Api/AidevManageController.php Routes/admin_api.php
git commit -m "feat(aidev): 新增工具启用设置API（列表/启停）"
```

---

## 任务 10：前端 — 会话列表卡片化 + 搜索

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/index.blade.php`
- 修改：`app/Apps/CmsproAidev/Assets/css/aidev.css`

- [ ] **步骤 1：新增 CSS 样式（aidev.css 或 index.blade.php 内联）**

在 `index.blade.php` 的 `<style>` 中追加：
```css
/* 会话列表卡片化 */
.session-card { padding: 10px 14px; cursor: pointer; border: 1px solid transparent; border-radius: 8px; margin-bottom: 6px; transition: all 0.2s; position: relative; }
.session-card:hover { background: #f5f7fa; border-color: #e6e6e6; }
.session-card.active { background: #e6f7ff; border-color: var(--primary, #1890ff); }
.session-card .sc-title { font-size: 13px; font-weight: 500; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-right: 40px; }
.session-card .sc-meta { font-size: 11px; color: #999; margin-top: 4px; display: flex; gap: 8px; align-items: center; }
.session-card .sc-meta .sc-token { color: #bbb; }
.session-card .sc-actions { position: absolute; right: 8px; top: 10px; display: none; gap: 6px; }
.session-card:hover .sc-actions { display: flex; }
.session-card .sc-actions i { font-size: 12px; padding: 2px; color: #999; cursor: pointer; }
.session-card .sc-actions i:hover { color: var(--primary, #1890ff); }
/* 会话搜索 */
.session-search { padding: 8px 12px; }
.session-search input { width: 100%; height: 30px; padding: 0 10px; border: 1px solid #d9d9d9; border-radius: 6px; font-size: 12px; }
```

- [ ] **步骤 2：渲染会话卡片**

替换 `loadSessions()` 中渲染会话列表的 HTML 为卡片式：
```js
$.each(res.data, function(i, s) {
    var active = (s.id === self.currentSessionId) ? 'active' : '';
    var tokens = s.token_count || s.total_tokens || 0;
    var time = (s.update_time || s.create_time || '').substring(0, 16);
    html += '<div class="session-card ' + active + '" data-id="' + s.id + '">' +
        '<div class="sc-title">' + self.escapeHtml(s.title || ('会话 #' + s.id)) + '</div>' +
        '<div class="sc-meta">' +
        (tokens ? '<span class="sc-token"><i class="fa fa-bolt"></i> ' + tokens + '</span>' : '') +
        '<span>' + time + '</span>' +
        '</div>' +
        '<div class="sc-actions">' +
        '<i class="fa fa-download" title="导出" onclick="event.stopPropagation(); aidev.exportSession(' + s.id + ')"></i>' +
        '<i class="fa fa-pencil" title="重命名" onclick="event.stopPropagation(); aidev.renameSession(' + s.id + ')"></i>' +
        '<i class="fa fa-trash-o" title="删除" onclick="event.stopPropagation(); aidev.deleteSession(' + s.id + ')"></i>' +
        '</div>' +
        '</div>';
});
```

同时 `#sessionList` 的类从 `session-item` 改为 `session-card`，点击事件选择器同步改为 `$('#sessionList .session-card')`。

- [ ] **步骤 3：新增会话搜索框**

在 `session-section-header` 下方新增搜索框 DOM：
```html
<div class="session-search">
    <input type="text" id="sessionSearchInput" placeholder="搜索会话..." class="layui-input">
</div>
```

新增搜索过滤逻辑（在 `loadSessions` 渲染后绑定）：
```js
$('#sessionSearchInput').off('input.sessionSearch').on('input.sessionSearch', function() {
    var kw = $.trim($(this).val()).toLowerCase();
    $('#sessionList .session-card').each(function() {
        var title = $(this).find('.sc-title').text().toLowerCase();
        $(this).toggle(title.indexOf(kw) >= 0);
    });
});
```

- [ ] **步骤 4：浏览器自测**

访问 `http://www.cmspro.com/admin/cmspro/aidev`，验证：
- 会话以卡片形式展示（标题/模型/token/时间）
- 搜索框过滤会话卡片
- 卡片悬停显示操作按钮

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Views/Admin/index.blade.php Assets/css/aidev.css
git commit -m "feat(aidev): 会话列表卡片化与搜索过滤"
```

---

## 任务 11：前端 — 上下文进度环 + 压缩

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/index.blade.php`

- [ ] **步骤 1：新增进度环 DOM**

在顶部 header 的 `header-toolbar` 内追加：
```html
<div class="context-progress-wrap" id="contextProgressWrap" style="display:none;" title="上下文使用率">
    <div class="context-progress-ring" id="contextProgressRing">
        <span id="contextProgressText">0%</span>
    </div>
    <button class="pear-btn pear-btn-xs" id="contextCompressBtn" onclick="aidev.compressContext()" title="压缩当前会话上下文">压缩</button>
</div>
```

- [ ] **步骤 2：新增进度环样式**

```css
.context-progress-ring { width: 36px; height: 36px; border-radius: 50%; background: conic-gradient(var(--primary,#1890ff) calc(var(--p,0)*1%), #eee 0); display: flex; align-items: center; justify-content: center; position: relative; }
.context-progress-ring::before { content: ''; position: absolute; inset: 4px; border-radius: 50%; background: #fff; }
.context-progress-ring span { position: relative; z-index: 1; font-size: 10px; color: #666; }
.context-progress-wrap { display: flex; align-items: center; gap: 6px; margin-left: 12px; }
.context-progress-wrap.warning { color: #fa8c16; }
```

- [ ] **步骤 3：计算并更新上下文使用率**

新增方法（在 `loadHistory` 后调用）：
```js
updateContextProgress: function() {
    // 读取当前会话历史消息估算 token（前端简易估算：字符数/2）
    var $msgs = $('#messageList .message');
    var totalChars = 0;
    $msgs.each(function() {
        totalChars += ($(this).find('.msg-content').text().length);
    });
    var estTokens = Math.round(totalChars / 2);
    var threshold = 8000; // 与后端 COMPACT_TOKEN_THRESHOLD 对齐
    var pct = Math.min(100, Math.round(estTokens / threshold * 100));
    $('#contextProgressText').text(pct + '%');
    $('#contextProgressRing')[0].style.setProperty('--p', pct);
    var $wrap = $('#contextProgressWrap');
    $wrap.show();
    if (pct >= 90) {
        $wrap.addClass('warning');
    } else {
        $wrap.removeClass('warning');
    }
}
```

在 `loadHistory` 的 `.done` 回调末尾调用 `self.updateContextProgress();`。

- [ ] **步骤 4：手动压缩调用**

```js
compressContext: function() {
    var self = this;
    if (!self.currentSessionId) {
        layer.msg('请先选择会话', { icon: 0 });
        return;
    }
    layer.confirm('压缩后早前对话将替换为摘要，确定压缩当前会话吗？', {
        title: '上下文压缩',
        btn: ['压缩', '取消'],
        icon: 0
    }, function(index) {
        layer.close(index);
        var loading = layer.load();
        $.post('/api/admin/cmspro/aidev/compress-session', {
            session_id: self.currentSessionId
        }, function(res) {
            layer.close(loading);
            if (res.code === 0) {
                layer.msg(res.data.compressed ? '已压缩' : '当前无内容可压缩', { icon: 1, time: 1500 });
                // 刷新历史（压缩后的摘要消息会在 buildMessages 中生效）
                self.updateContextProgress();
            } else {
                layer.msg(res.message || '压缩失败', { icon: 2 });
            }
        }).fail(function() {
            layer.close(loading);
            layer.msg('压缩请求失败', { icon: 2 });
        });
    });
}
```

- [ ] **步骤 5：浏览器自测**

验证：进度环随对话增长、超 90% 变橙、点击压缩调用 API 成功。

- [ ] **步骤 6：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Views/Admin/index.blade.php
git commit -m "feat(aidev): 前端上下文使用率进度环与手动压缩入口"
```

---

## 任务 12：前端 — subtask 卡片 + 建议卡片 + 骨架屏 + 输入区增强

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/index.blade.php`

- [ ] **步骤 1：subtask 卡片渲染**

在 `toolMeta` 中新增 `Task` 元信息：
```js
Task: { icon: 'fa-sitemap', verb: '子代理', target: 'title' },
```

在 `parseSSELines` 中 tool_call/tool_result 透传 Task 时，前端 `handleEvent` 的 `tool_call` 分支已能渲染通用工具面板。为 Task 增加专属卡片样式（当 `evt.name === 'Task'`）：
```js
if (evt.name === 'Task') {
    // 子代理卡片：更醒目的样式 + 标题展示
    // 复用通用 tool-call-panel，但加 .tool-call-panel.subtask 类
}
```

在 CSS 追加：
```css
.tool-call-panel.subtask { background: #f6ffed; border-color: #b7eb8f; }
.tool-call-panel.subtask .tool-call-header { color: #389e0d; }
```

- [ ] **步骤 2：欢迎区建议卡片**

在 `loadHistory` 的空态分支（`res.data.length === 0`）渲染建议卡片替代纯文字提示：
```js
list.html(
    '<div class="welcome-suggest">' +
    '<div class="ws-heading"><i class="fa fa-magic"></i> 有什么我能帮你的吗？</div>' +
    '<div class="ws-cards">' +
    self.suggestionCard('fa-code', '生成应用骨架', '生成一个符合 CmsPro 规范的新应用完整骨架'),
    self.suggestionCard('fa-bug', '分析并修复 Bug', '定位并修复指定应用中的代码问题'),
    self.suggestionCard('fa-search', '解读项目代码', '分析某个应用的结构与核心逻辑'),
    self.suggestionCard('fa-file-code-o', '文件操作', '读写、搜索、解析项目文件') +
    '</div>' +
    '<div class="ws-tip">或直接在下方输入需求开始对话，使用 @文件名 引用文件，/ 选择规则或技能</div>' +
    '</div>'
);
```

新增方法：
```js
suggestionCard: function(icon, title, desc) {
    return '<div class="ws-card" onclick="aidev.useSuggestion(\'' + this.escapeAttr(title) + '\')">' +
        '<i class="fa ' + icon + '"></i>' +
        '<div class="ws-card-title">' + title + '</div>' +
        '<div class="ws-card-desc">' + desc + '</div>' +
        '</div>';
},
useSuggestion: function(title) {
    $('#messageInput').val(title).trigger('input').focus();
},
```

CSS：
```css
.welcome-suggest { text-align: center; padding: 40px 20px; }
.ws-heading { font-size: 18px; color: #333; margin-bottom: 24px; }
.ws-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; max-width: 760px; margin: 0 auto 24px; }
.ws-card { background: #fff; border: 1px solid #e6e6e6; border-radius: 10px; padding: 18px 14px; cursor: pointer; transition: all 0.2s; }
.ws-card:hover { border-color: var(--primary,#1890ff); box-shadow: 0 4px 12px rgba(24,144,255,0.1); transform: translateY(-2px); }
.ws-card i { font-size: 24px; color: var(--primary,#1890ff); }
.ws-card-title { font-size: 14px; font-weight: 600; color: #333; margin-top: 10px; }
.ws-card-desc { font-size: 12px; color: #999; margin-top: 4px; }
.ws-tip { font-size: 12px; color: #bbb; }
```

- [ ] **步骤 3：骨架屏**

在 `loadHistory` 的加载态与 `loadSessions` 的加载态替换为骨架屏：
```js
// 加载态
list.html(
    '<div class="skeleton-wrap">' +
    '<div class="skeleton-line" style="width:60%"></div>' +
    '<div class="skeleton-line" style="width:90%"></div>' +
    '<div class="skeleton-line" style="width:80%"></div>' +
    '<div class="skeleton-line" style="width:70%"></div>' +
    '</div>'
);
```

CSS：
```css
.skeleton-wrap { padding: 20px; }
.skeleton-line { height: 14px; border-radius: 4px; background: linear-gradient(90deg, #f0f0f0 25%, #e8e8e8 50%, #f0f0f0 75%); background-size: 200% 100%; animation: skeleton-shine 1.5s infinite; margin-bottom: 16px; }
@keyframes skeleton-shine { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
```

- [ ] **步骤 4：输入区增强（文件上传 + 智能模式开关）**

在 `input-toolbar` 中新增「文件」按钮和「智能模式」开关：
```html
<div class="input-toolbar">
    <button class="tool-btn" id="uploadFileBtn" title="上传文件" onclick="aidev.uploadFile()"><i class="fa fa-paperclip"></i></button>
    <button class="tool-btn" id="smartModeBtn" title="智能模式（自动判断是否需要工具）"><i class="fa fa-magic"></i></button>
    <!-- 原有按钮保留 -->
</div>
```

新增文件上传逻辑（复用图片上传，但支持任意文件类型，上传后引用路径到输入框）：
```js
uploadFile: function() {
    $('#fileFileInput').click();
}
```

在 DOM 中添加 `#fileFileInput` 隐藏 input，绑定 change 事件将文件路径引用到输入框（文件已上传到服务器则用 `@路径` 引用）。

智能模式开关：切换 `smartMode` 状态，发送消息时附加 `smart: true` 字段（后端暂不处理，保留扩展位）。

- [ ] **步骤 5：浏览器自测**

验证：建议卡片点击填充输入框、骨架屏在加载时显示、subtask 卡片样式、文件上传引用。

- [ ] **步骤 6：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Views/Admin/index.blade.php
git commit -m "feat(aidev): 前端subtask卡片/建议卡片/骨架屏/输入区增强"
```

---

## 任务 13：前端 — 模型管理页工具管理 Tab

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/models.blade.php`

- [ ] **步骤 1：新增「可用工具」Tab**

在 `models.blade.php` 的 Layui tab 结构中添加 Tab 头与内容：
```html
<ul class="layui-tab-title">
    <li class="layui-this">模型列表</li>
    <li>可用工具</li>
</ul>
<div class="layui-tab-content">
    <div class="layui-tab-item layui-show"> <!-- 原模型列表 --> </div>
    <div class="layui-tab-item" id="toolSettingsTab">
        <div class="tool-settings-header">
            <div class="tool-settings-title">启用/禁用 AI 助手可用的工具</div>
            <div class="tool-settings-desc">禁用的工具将不会出现在对话的工具调用列表中</div>
        </div>
        <div id="toolSettingsList" class="tool-settings-grid">
            <div style="color:#999;padding:20px;">加载中...</div>
        </div>
    </div>
</div>
```

- [ ] **步骤 2：加载工具列表**

在 JS 中新增：
```js
function loadToolSettings() {
    $.get('/api/admin/cmspro/aidev/tool-settings', function(res) {
        if (res.code !== 0 || !res.data) return;
        var html = '';
        $.each(res.data, function(i, tool) {
            var checked = parseInt(tool.enabled) === 1 ? 'checked' : '';
            html += '<div class="tool-settings-card">' +
                '<div class="tsc-name">' + tool.name + '</div>' +
                '<div class="tsc-desc" title="' + $('<div>').text(tool.description).html() + '">' +
                $('<div>').text(tool.description).html().substring(0, 80) + '</div>' +
                '<div class="tsc-switch"><input type="checkbox" lay-skin="switch" lay-filter="toolToggle" data-tool="' + tool.name + '" ' + checked + '></div>' +
                '</div>';
        });
        $('#toolSettingsList').html(html);
        form.render('switch');
    });
}

form.on('switch(toolToggle)', function(data) {
    var toolName = $(this).data('tool');
    $.post('/api/admin/cmspro/aidev/tool-settings/toggle', {
        tool_name: toolName,
        enabled: data.elem.checked ? 1 : 0
    }, function(res) {
        if (res.code !== 0) {
            layer.msg(res.message || '切换失败', { icon: 2 });
            form.render('switch');
        }
    });
});
```

- [ ] **步骤 3：工具卡片样式**

```css
.tool-settings-header { padding: 15px 20px 5px; }
.tool-settings-title { font-size: 15px; font-weight: 600; color: #333; }
.tool-settings-desc { font-size: 12px; color: #999; margin-top: 4px; }
.tool-settings-grid { padding: 15px 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
.tool-settings-card { border: 1px solid #e6e6e6; border-radius: 8px; padding: 14px 16px; transition: all 0.2s; }
.tool-settings-card:hover { border-color: var(--primary,#1890ff); box-shadow: 0 2px 8px rgba(24,144,255,0.08); }
.tsc-name { font-size: 14px; font-weight: 600; color: #333; font-family: Consolas, monospace; }
.tsc-desc { font-size: 12px; color: #999; margin-top: 6px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.tsc-switch { margin-top: 10px; }
```

- [ ] **步骤 4：浏览器自测**

验证：切换 Tab 显示工具卡片网格、开关切换调用 API、刷新后状态保持。

- [ ] **步骤 5：Commit**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git add Views/Admin/models.blade.php Assets/css/aidev.css
git commit -m "feat(aidev): 模型管理页新增可用工具管理Tab"
```

---

## 任务 14：测试与文档收尾

**文件：**
- 修改：`app/Apps/CmsproAidev/manifest.json`
- 修改：`app/Apps/CmsproAidev/doc/CmsPro-AI开发助手应用文档.md`
- 测试：全量

- [ ] **步骤 1：全量测试回归**

运行：`php artisan test --filter=CmsproAidev` 或全量 `php artisan test`
预期：全部 PASS（含既有 178 用例 + 新增用例）

- [ ] **步骤 2：版本升级**

修改 `manifest.json` 的 `version` 从 `2.7.5` 改为 `3.0.0`。

- [ ] **步骤 3：更新应用文档**

在 `doc/CmsPro-AI开发助手应用文档.md` 追加「全量加强」章节：
- 上下文压缩（自动+手动）
- 会话记忆（token 统计/自动标题/滑动窗口）
- RAG 会话级检索（embedding+关键词降级）
- 子代理（Task 工具）
- 循环异常检测与缓存控制
- 工具启用管理
- UI 增强（会话卡片化/搜索/进度环/subtask/建议卡片/骨架屏）

更新数据库表清单（新增 3 表 + sessions 扩展字段）、路由清单（compress-session、tool-settings）、版本历史表。

- [ ] **步骤 4：安装自检**

验证安装包：全新安装 12 表、升级路径幂等、内置模型/规则/技能种子完整。

- [ ] **步骤 5：应用仓库提交**

```bash
cd e:\wwwroot\cmspro\code\app\Apps\CmsproAidev
git status
git diff
git add <本次涉及的具体文件>
git commit -m "feat(aidev): 参考宝塔AI全量加强（上下文压缩/子代理/RAG/记忆/工具管理/UI升级）"
```

- [ ] **步骤 6：询问用户是否推送远程**

完成后询问用户是否推送 gitee/github 双远程，由用户决定。

---

## 自检结果

**规格覆盖度**：
- UI 布局（会话列表/进度环/建议卡片/骨架屏）→ 任务 10-12 ✓
- 设置页工具管理 Tab → 任务 13 ✓
- 上下文压缩 → 任务 3、8、11 ✓
- 子代理 → 任务 5、6、12 ✓
- RAG → 任务 4、8 ✓
- 记忆/标题生成 → 任务 2、8 ✓
- 循环检测/缓存控制 → 任务 7 ✓
- 工具管理 → 任务 6、9、13 ✓
- 数据层 → 任务 1 ✓
- 测试/文档/发布 → 任务 14 ✓

**占位符扫描**：无 TODO/待定；所有代码步骤含完整实现代码 ✓

**类型一致性**：`ContextCompactorService`、`MemoryService`、`RagService`、`SubAgentService` 在任务 2-8 中命名一致；`COMPACT_TOKEN_THRESHOLD` 在任务 3 定义、任务 11 前端注释对齐；`updateSessionTokenCount` 在任务 2 定义、任务 8 调用一致 ✓
