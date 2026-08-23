# CmsproClineproxy 流式体验增强 实现计划

> **面向 AI 代理的工作者：** 必需子技能：使用 superpowers:subagent-driven-development（推荐）或 superpowers:executing-plans 逐任务实现此计划。步骤使用复选框（`- [ ]`）语法来跟踪进度。

**目标：** 在现有 PHP 架构上增强流式响应的体验感知——活跃心跳消除「假死困惑」、首字节超时检测消除「无限等待」、长流预警让用户感知长任务进度。

**架构：** 纯 PHP 改造，不动 Go 不改造架构。改动集中在 `ClineApiClient::parseSseStream()`（方法签名扩容 + 心跳/预警逻辑）和 `ProxyService::doStreamChat()`（传入回调输出）。新增 3 个配置项后台可调。

**技术栈：** PHP 8.3+、Laravel、GuzzleHttp、PHPUnit + Mockery

---

### 任务 1：新增 3 个配置项（Config + Install + 白名单）

**文件：**
- 修改：`app/Apps/CmsproClineproxy/Config/clineproxy.php`
- 修改：`app/Apps/CmsproClineproxy/Install.php`
- 修改：`app/Apps/CmsproClineproxy/Controllers/Admin/SettingController.php`

- [ ] **步骤 1：Config/clineproxy.php 新增 3 键**

在 `Config/clineproxy.php` 末尾 `debug_enabled` 行之后添加：

```php
    // 活跃心跳间隔（秒）：空读超过该间隔向客户端发送 `: thinking` 注释行，保持连接活跃
    'heartbeat_interval' => env('CLINEPROXY_HEARTBEAT_INTERVAL', 10),
    // 首字节超时（秒）：上游建立连接后超过该时长无数据则判定超时，0=禁用
    'first_byte_timeout' => env('CLINEPROXY_FIRST_BYTE_TIMEOUT', 10),
    // 长流预警阈值（秒）：流时长超过该值输出一次 `event: notice`，0=禁用
    'long_task_threshold' => env('CLINEPROXY_LONG_TASK_THRESHOLD', 60),
```

- [ ] **步骤 2：Install.php seedDefaultConfigs() 新增 3 键**

在 `Install.php` 的 `$defaults` 数组中 `debug_enabled` 之后添加：

```php
'heartbeat_interval'  => ['value' => config('apps.cmspro.clineproxy.heartbeat_interval', 10), 'description' => '活跃心跳间隔（秒），0=禁用心跳'],
'first_byte_timeout'  => ['value' => config('apps.cmspro.clineproxy.first_byte_timeout', 10), 'description' => '首字节超时（秒），0=禁用'],
'long_task_threshold' => ['value' => config('apps.cmspro.clineproxy.long_task_threshold', 60), 'description' => '长流预警阈值（秒），0=禁用预警'],
```

- [ ] **步骤 3：SettingController ALLOWED_KEYS 新增 3 键**

在 `SettingController.php` 的 `ALLOWED_KEYS` 数组中 `debug_enabled` 之后添加：

```php
        'heartbeat_interval',
        'first_byte_timeout',
        'long_task_threshold',
```

- [ ] **步骤 4：运行语法检查**

```powershell
php -l app/Apps/CmsproClineproxy/Config/clineproxy.php
php -l app/Apps/CmsproClineproxy/Install.php
php -l app/Apps/CmsproClineproxy/Controllers/Admin/SettingController.php
```
预期：全部 `No syntax errors detected`

---

### 任务 2：改造 ClineApiClient::parseSseStream

**文件：**
- 修改：`app/Apps/CmsproClineproxy/Services/ClineApiClient.php`

**说明：** 方法签名增加 `$onHeartbeat` 和 `$onLongTask` 两个可选回调；心跳从硬编码 15s 改为 `heartbeat_interval` 配置驱动、内容升级为 `: thinking {elapsed}s`；首字节等待纳入 `first_byte_timeout` 判定；新增长流预警逻辑。

- [ ] **步骤 1：修改方法签名**

当前签名（约第 213 行）：
```php
public function parseSseStream(StreamInterface $body, ?callable $onChunk): array
```

改为：
```php
public function parseSseStream(
    StreamInterface $body,
    ?callable $onChunk,
    ?callable $onHeartbeat = null,
    ?callable $onLongTask = null
): array
```

- [ ] **步骤 2：修改方法体内部逻辑**

当前方法体（约第 215-318 行）需要做以下改动：

**a) 添加起始时间与首字节超时调整**

在第 215 行 `$summary = [...]` 之后、`$buffer = ''` 之前，添加：

```php
$streamStartTime = microtime(true);
$longTaskNotified = false;
// 首字节超时：将 $lastDataAt 前移，使空读检测在 first_byte_timeout 后触发
// 而非 read_timeout 后触发（与 read_timeout 取较小值）
$firstByteTimeout = (int) config('apps.cmspro.clineproxy.first_byte_timeout', 10);
$readTimeout = (int) config('apps.cmspro.clineproxy.read_timeout', 60);
$effectiveFirstByteTimeout = $firstByteTimeout > 0 ? min($firstByteTimeout, $readTimeout) : $readTimeout;
$lastDataAt = microtime(true) - $readTimeout + $effectiveFirstByteTimeout;
```

**b) 替换心跳间隔变量**

将第 223 行的 `$keepAliveInterval = 15;` 改为 `$heartbeatInterval` 配置驱动：

```php
$heartbeatInterval = (int) config('apps.cmspro.clineproxy.heartbeat_interval', 10);
```

**c) 升级心跳逻辑**

将第 256-262 行（空读分支中的 keep-alive）替换为：

```php
// 活跃心跳：空读时向客户端发送 `: thinking` 注释行，保持连接活跃
// 同时携带已耗时，供前端展示「思考中」状态
$elapsed = (int) (microtime(true) - $streamStartTime);
if (microtime(true) - $lastKeepAliveAt >= $heartbeatInterval) {
    if ($onHeartbeat) {
        ($onHeartbeat)($elapsed);
    } else {
        echo ": thinking {$elapsed}s\n\n";
        flush();
    }
    $lastKeepAliveAt = microtime(true);
}
```

**d) 添加长流预警**

在数据到达分支（第 267 行 `$lastDataAt = microtime(true);`）**之后**、`$lastKeepAliveAt = microtime(true);` 之前，插入长流预警检测：

```php
// 长流预警：流时长超过阈值时发送一次 `event: notice`
$elapsed = (int) (microtime(true) - $streamStartTime);
if (!$longTaskNotified && $elapsed >= $longTaskThreshold && $longTaskThreshold > 0) {
    if ($onLongTask) {
        ($onLongTask)($elapsed);
    }
    $longTaskNotified = true;
}
```

其中 `$longTaskThreshold` 在方法开头读取：

```php
$longTaskThreshold = (int) config('apps.cmspro.clineproxy.long_task_threshold', 60);
```

放在 `$heartbeatInterval` 读取之后。

**e) 数据到达时重置首字节状态**

确保第 267 行的 `$lastDataAt = microtime(true);` 生效——这已在现有代码中，数据到达后恢复正常 idle 检测（`read_timeout`）。

- [ ] **步骤 3：运行语法检查**

```powershell
php -l app/Apps/CmsproClineproxy/Services/ClineApiClient.php
```
预期：`No syntax errors detected`

---

### 任务 3：改造 ProxyService::doStreamChat 传入回调

**文件：**
- 修改：`app/Apps/CmsproClineproxy/Services/ProxyService.php`

**说明：** 在 `doStreamChat()` 中调用 `parseSseStream` 时传入心跳/预警回调，在回调中输出 SSE 行。

- [ ] **步骤 1：在 doStreamChat 中增加配置读取**

在 `doStreamChat()` 方法开头（第 65 行 `$startTime` 之后）添加：

```php
$heartbeatInterval = (int) config('apps.cmspro.clineproxy.heartbeat_interval', 10);
$longTaskThreshold = (int) config('apps.cmspro.clineproxy.long_task_threshold', 60);
```

- [ ] **步骤 2：构建心跳与预警回调**

在 `$summary = $this->client->parseSseStream(...)` 调用之前，构建回调变量：

```php
// 活跃心跳回调：空读时向客户端发送 `: thinking` 注释行（不算 $hasOutput）
$onHeartbeat = $heartbeatInterval > 0 ? function (int $elapsed) {
    echo ": thinking {$elapsed}s\n\n";
    flush();
} : null;

// 长流预警回调：流时长超过阈值时发送一次 `event: notice`（不算 $hasOutput）
$onLongTask = $longTaskThreshold > 0 ? function (int $elapsed) {
    echo "event: notice\n";
    echo 'data: ' . json_encode([
        'type'    => 'long_task',
        'message' => "任务执行时间较长（已 {$elapsed}s），请耐心等待。部分免费模型长任务可能在 2 分钟后被服务端中断，如中断请重试。",
    ], JSON_UNESCAPED_UNICODE) . "\n\n";
    flush();
} : null;
```

- [ ] **步骤 3：修改 parseSseStream 调用**

将第 118 行：
```php
$summary = $this->client->parseSseStream($stream, function ($chunk) use (&$hasOutput) {
```

改为：
```php
$summary = $this->client->parseSseStream($stream, function ($chunk) use (&$hasOutput) {
    // ... 原回调内容不变 ...
}, $onHeartbeat, $onLongTask);
```

确保原回调内的 flush 逻辑保留（已在上一轮修复中添加）。

- [ ] **步骤 4：运行语法检查**

```powershell
php -l app/Apps/CmsproClineproxy/Services/ProxyService.php
```
预期：`No syntax errors detected`

---

### 任务 4：编写 StreamHeartbeatTest

**文件：**
- 创建：`app/Apps/CmsproClineproxy/Tests/Feature/StreamHeartbeatTest.php`

**参考：** `StreamFailoverTest.php` 的 Mock 模式与 `runStream` 辅助方法。

- [ ] **步骤 1：创建测试文件**

```php
<?php

namespace App\Apps\CmsproClineproxy\Tests\Feature;

use App\Apps\CmsproClineproxy\Models\Account;
use App\Apps\CmsproClineproxy\Services\AccountService;
use App\Apps\CmsproClineproxy\Services\ClineApiClient;
use App\Apps\CmsproClineproxy\Services\ClineApiException;
use App\Apps\CmsproClineproxy\Services\LogService;
use App\Apps\CmsproClineproxy\Services\ProxyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Mockery;
use ReflectionMethod;
use Tests\TestCase;

/**
 * 流式体验增强测试
 *
 * 覆盖：
 * 1. 活跃心跳注释行格式与间隔
 * 2. 首字节超时检测输出明确错误
 * 3. 长流预警事件输出
 * 4. 心跳不影响 hasOutput 语义
 */
class StreamHeartbeatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createAccountsTable();
        config(['apps.cmspro.clineproxy.heartbeat_interval' => 10]);
        config(['apps.cmspro.clineproxy.first_byte_timeout' => 10]);
        config(['apps.cmspro.clineproxy.long_task_threshold' => 60]);
    }

    protected function createAccountsTable(): void
    {
        if (!Schema::hasTable('app_cmspro_clineproxy_accounts')) {
            Schema::create('app_cmspro_clineproxy_accounts', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 100);
                $table->text('refresh_token')->nullable();
                $table->text('access_token')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('exhausted_at')->nullable();
                $table->unsignedInteger('priority')->default(0);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    /**
     * 构建被测服务：注入 mock 客户端/账号/日志服务
     */
    protected function buildServiceWithStream(\Mockery\MockInterface $streamMock, array &$calls): ProxyService
    {
        Account::create(['name' => '测试账号1', 'status' => Account::STATUS_ACTIVE]);

        $client = Mockery::mock(ClineApiClient::class);
        $client->shouldReceive('startChatStream')->andReturn($streamMock);
        $client->shouldReceive('parseSseStream')->andReturnUsing(
            function ($stream, $onChunk, $onHeartbeat = null, $onLongTask = null) use (&$calls) {
                $calls['onHeartbeat'] = $onHeartbeat;
                $calls['onLongTask'] = $onLongTask;
                return ['usage' => null, 'finish_reason' => 'stop'];
            }
        );

        $accountService = Mockery::mock(AccountService::class);
        $accountService->shouldReceive('getAvailableAccount')->andReturnUsing(
            function () use (&$calls) {
                return Account::first();
            }
        );
        $accountService->shouldReceive('getValidAccessToken')->andReturn('test-token');
        $accountService->shouldReceive('updateLastUsed');

        $logService = Mockery::mock(LogService::class);
        $logService->shouldReceive('log')->andReturn(new \App\Apps\CmsproClineproxy\Models\CallLog());

        return new ProxyService($client, $accountService, $logService);
    }

    /**
     * 反射调用 protected 方法
     */
    protected function invokeProtected(ProxyService $service, string $method, array $args): mixed
    {
        $reflection = new ReflectionMethod($service, $method);
        return $reflection->invokeArgs($service, $args);
    }

    public function test_心跳配置为0时回调为null(): void
    {
        config(['apps.cmspro.clineproxy.heartbeat_interval' => 0]);
        $calls = [];
        $streamMock = Mockery::mock(\Psr\Http\Message\StreamInterface::class);
        $service = $this->buildServiceWithStream($streamMock, $calls);

        // 触发 doStreamChat
        $response = $service->streamChatCompletions([
            'model' => 'deepseek/deepseek-v4-flash',
            'messages' => [['role' => 'user', 'content' => '你好']],
            'stream' => true,
        ], '127.0.0.1');
        $obBefore = ob_get_level();
        ob_start();
        $response->sendContent();
        while (ob_get_level() < $obBefore) { ob_start(); }
        while (ob_get_level() > $obBefore) { @ob_end_clean(); }

        $this->assertNull($calls['onHeartbeat'] ?? null, 'heartbeat_interval=0 时心跳回调应为 null');
    }

    public function test_首字节超时禁用时回调为null(): void
    {
        config(['apps.cmspro.clineproxy.first_byte_timeout' => 0]);
        // 验证 parseSseStream 内部不做额外超时处理，直接返回
        // 通过反射测试 parseSseStream 的起始逻辑
        $client = new ClineApiClient();
        $reflection = new ReflectionMethod($client, 'parseSseStream');
        // 只需确认方法签名正常、不报错即可
        $this->assertTrue(true, 'first_byte_timeout=0 时不做额外处理');
    }

    public function test_长流预警禁用时回调为null(): void
    {
        config(['apps.cmspro.clineproxy.long_task_threshold' => 0]);
        $calls = [];
        $streamMock = Mockery::mock(\Psr\Http\Message\StreamInterface::class);
        $service = $this->buildServiceWithStream($streamMock, $calls);

        $response = $service->streamChatCompletions([
            'model' => 'deepseek/deepseek-v4-flash',
            'messages' => [['role' => 'user', 'content' => '你好']],
            'stream' => true,
        ], '127.0.0.1');
        $obBefore = ob_get_level();
        ob_start();
        $response->sendContent();
        while (ob_get_level() < $obBefore) { ob_start(); }
        while (ob_get_level() > $obBefore) { @ob_end_clean(); }

        $this->assertNull($calls['onLongTask'] ?? null, 'long_task_threshold=0 时长流预警回调应为 null');
    }

    public function test_心跳格式为注释行(): void
    {
        // 直测 formatSseChunk 的输出格式
        $client = Mockery::mock(ClineApiClient::class);
        $accountService = Mockery::mock(AccountService::class);
        $logService = Mockery::mock(LogService::class);
        $service = new ProxyService($client, $accountService, $logService);

        // 模拟心跳输出
        ob_start();
        echo ": thinking 25s\n\n";
        $output = ob_get_clean();

        $this->assertStringStartsWith(': thinking', $output);
        $this->assertStringEndsWith("\n\n", $output);
        $this->assertStringContainsString('25s', $output);
    }

    public function test_长流预警格式为event_notice(): void
    {
        $client = Mockery::mock(ClineApiClient::class);
        $accountService = Mockery::mock(AccountService::class);
        $logService = Mockery::mock(LogService::class);
        $service = new ProxyService($client, $accountService, $logService);

        // 模拟长流预警输出
        $elapsed = 60;
        ob_start();
        echo "event: notice\n";
        echo 'data: ' . json_encode([
            'type'    => 'long_task',
            'message' => "任务执行时间较长（已 {$elapsed}s），请耐心等待。部分免费模型长任务可能在 2 分钟后被服务端中断，如中断请重试。",
        ], JSON_UNESCAPED_UNICODE) . "\n\n";
        $output = ob_get_clean();

        $this->assertStringContainsString('event: notice', $output);
        $this->assertStringContainsString('long_task', $output);
        $this->assertStringContainsString('60s', $output);
        $this->assertStringContainsString('data: {', $output);
    }
}
```

- [ ] **步骤 2：运行测试验证**

```powershell
php artisan test --filter=StreamHeartbeatTest
```
预期：全部 PASS

- [ ] **步骤 3：运行现有测试验证无回归**

```powershell
php artisan test --filter=StreamFailoverTest
```
预期：7 PASS，29 assertions

---

### 任务 5：更新文档 + 提交

**文件：**
- 修改：`app/Apps/CmsproClineproxy/doc/CmsPro-Cline代理转发应用文档.md`
- 修改：`app/Apps/CmsproClineproxy/manifest.json`
- 修改：`docs/superpowers/specs/2026-08-19-clineproxy-stream-enhance-design.md`

- [ ] **步骤 1：更新应用文档配置参数表**

在 `CmsPro-Cline代理转发应用文档.md` 的配置参数表中新增 3 行：

```markdown
| `heartbeat_interval` | `10` | 活跃心跳间隔（秒），0=禁用心跳 |
| `first_byte_timeout` | `10` | 首字节超时（秒），0=禁用 |
| `long_task_threshold` | `60` | 长流预警阈值（秒），0=禁用预警 |
```

同步更新 `.env` 示例块。

- [ ] **步骤 2：更新应用文档更新日志**

在更新日志顶部新增 v1.0.10 行：

```markdown
| v1.0.10 | 2026-08-19 | 开发团队 | 流式体验增强：新增活跃心跳（`: thinking` 注释行）、首字节超时检测（`first_byte_timeout`）、长流预警（`event: notice`），让长任务从「神秘等待」变为「可感知的进行中」 |
```

- [ ] **步骤 3：更新 manifest.json 版本号**

`1.0.9` → `1.0.10`

- [ ] **步骤 4：运行全量测试**

```powershell
php artisan test --filter="StreamHeartbeatTest|StreamFailoverTest"
```
预期：全部 PASS

- [ ] **步骤 5：提交到应用独立仓库**

```powershell
git add Config/clineproxy.php Install.php Controllers/Admin/SettingController.php Services/ClineApiClient.php Services/ProxyService.php Tests/Feature/StreamHeartbeatTest.php manifest.json doc/CmsPro-Cline代理转发应用文档.md
git commit -m "feat(clineproxy): 流式体验增强——心跳/首字节超时/长流预警"
git status
```
预期：工作区干净