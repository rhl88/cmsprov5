# CmsproClineproxy 流式体验增强 设计文档

> 版本：1.0.0 | 日期：2026-08-19
> 状态：已实现（v1.0.10）

---

## 一、背景与目标

### 1.1 背景

CmsproClineproxy 应用当前采用 PHP-FPM 同步透传架构，将 Cline 账号凭证包装为标准 OpenAI 兼容 API。实际使用中用户感知到以下「慢/卡」问题：

| 现象 | 表现 |
|------|------|
| 首字节慢 | 发送消息后到首个 token 出现前等待时间长 |
| 中途卡顿 | 输出过程中停顿，像「卡死」又恢复 |
| 长流被中断 | 长对话/工具调用在约 2 分钟时被上游中断（日志已证实，上游 Cline 网关硬限制） |
| 假死困惑 | 请求后长时间无响应，不知道 AI 是「思考中」还是「挂了」 |

其中「长流 2 分钟被中断」已确认为**上游 Cline 网关（api.cline.bot）对单次流式长连接的硬性限制**（13 次同类失败覆盖 7 个账号，耗时全部 129-158s），PHP 与 Go 均无法改变上游行为。但「假死困惑」「中途卡顿」「首字节慢」可通过 PHP 侧体验增强显著改善。

### 1.2 目标

在**现有 PHP 架构上**（不动 Go、不改架构），通过流内状态机增强，让长任务从「神秘等待」变为「可感知的进行中」：

1. 客户端始终能感知流是「活的」（活跃心跳）
2. 首字节超时立即明确报错，不再无限等待（假死检测）
3. 长流进行中发出预警，让用户知道任务在正常执行（长流预警）

### 1.3 非目标

- 不引入 Go 网关（已确认自用场景 PHP 足够，Go 网关价值在抗高并发，后续另行规划）
- 不改变现有账号管理、模型管理、故障转移等已有功能
- 不破坏 OpenAI 兼容性（心跳为 SSE 注释行，预警为自定义 event，严格客户端忽略）

---

## 二、设计核心：流内状态机

### 2.1 现状梳理

当前 [ProxyService.php#L63-L268](file:///e:/wwwroot/cmspro/code/app/Apps/CmsproClineproxy/Services/ProxyService.php#L63-L268) 的 `doStreamChat()` 流程：

```
① 选账号 → ② 刷新 token → ③ startChatStream 建立上游连接
→ ④ 发初始 chunk（连接成功信号）
→ ⑤ parseSseStream 循环（空读时每 15s 发 ": keep-alive" 心跳）
→ ⑥ 上游中断 → 优雅收尾（[DONE]）
```

现有问题：
- 心跳仅「空读时」发送，且间隔 15s，客户端等待期仍感觉「没反应」
- 无首字节超时检测，上游迟迟不响应时客户端无限等待
- 无长流预警，2 分钟中断时用户毫无预兆

### 2.2 增强后的状态机

```
startChatStream(上游)
  │
  ├─ ① 首字节超时检测（first_byte_timeout，默认 5s）
  │     ├─ 超时：输出明确错误事件 + [DONE] → 结束
  │     └─ 收到首数据：进入流式循环
  │
  ├─ ② 发初始 chunk（连接成功信号，保留现有行为）
  │
  ├─ ③ parseSseStream 循环
  │     ├─ 每收到数据 → sanitize → echo + flush
  │     ├─ 每 heartbeat_interval（默认 10s）→ 强制发 ": thinking" 心跳
  │     └─ 流时长 ≥ long_task_threshold（默认 90s）→ 发一次 "event: notice" 长流预警
  │
  └─ ④ 上游中断 → 优雅收尾（[DONE]，保留现有行为）
```

### 2.3 三个增强点详解

#### 增强点 1：活跃心跳（解决「假死困惑」）

**现状**：空读 15s 发一次 `: keep-alive`

**改进**：
- 心跳间隔改为 `heartbeat_interval`（默认 10s）
- **仅空读超过心跳间隔时**发送 `: thinking {elapsed}s` 注释行 + `flush()`（数据流密集时数据本身即活跃信号，不发送冗余心跳）
- 心跳内容升级：携带当前已耗时，供前端展示「已思考 Ns」

```
: thinking 25s

```

**原理**：SSE 注释行（以 `:` 开头）按规范被客户端忽略，但**连接活跃本身**是最强的「我还活着」信号。前端可通过 `onprogress`/`onopen` 事件感知连接持续活跃，展示「思考中」动画。

**兼容性**：注释行被所有 SSE 客户端忽略，不破坏解析。

#### 增强点 2：首字节超时检测（解决「半天没响应」）

**现状**：连接失败才报错，上游建立连接后不响应时会无限等待（直到 `read_timeout` 60s）

**改进**：
- 在 `startChatStream` 返回流后，开启 `first_byte_timeout`（默认 10s）计时
- 从流中读取首行（`$body->read()` 或首条 `data:` 行）：
  - 10s 内收到 → 正常进入流式循环
  - 10s 超时 → 判定「上游响应超时」，输出明确错误事件 + `[DONE]` 收尾

> 默认值说明：跨境链路 TCP+TLS 握手约 0.3-1s，叠加上游排队与首 token 思考时间，5s 存在误杀慢思考请求的风险；10s 为合理窗口，既不误杀正常请求，也不让用户等待过久。

```
event: error
data: {"error":{"message":"上游响应超时(10s)，请重试或检查账号状态","type":"upstream_timeout","code":504},"choices":[{"index":0,"delta":{},"finish_reason":"stop"}]}
data: [DONE]
```

**注意**：错误事件必须携带 `choices` 字段（严格客户端要求），与现有 `formatSseError` 行为一致。

**实现方式**：不阻塞主流程。利用 `parseSseStream` 已具备的空读检测能力，在「首数据」前将 `$lastDataAt` 的初值设为首字节超时的期望时刻（即：首数据等待超过 `first_byte_timeout` 则判定超时，与 `read_timeout` 取较小者生效）。

#### 增强点 3：长流预警（解决「长流被中断」的困惑）

**现状**：流进行到任意时长后上游中断，静默收尾（`[DONE]`），用户不知道为何停止

**改进**：
- 流时长 ≥ `long_task_threshold`（默认 60s）时，发送一次业务事件：

> 默认值说明：上游 Cline 网关约 2 分钟（120s）硬中断长流，60s 预警可在中断点前留出 1 分钟缓冲，让用户有心理预期并提前准备重试。

```
event: notice
data: {"type":"long_task","message":"任务执行时间较长（已 60s），请耐心等待。部分免费模型长任务可能在 2 分钟后被服务端中断，如中断请重试。"}
```

- 该事件仅发送一次，不重复
- 客户端可选展示，忽略也不影响 SSE 解析

**兼容性**：`event:` 字段是 SSE 标准字段，OpenAI 兼容客户端对未知 event 类型跳过；`data:` 内容为自定义 JSON，不进入 `choices` 解析路径，不破坏严格客户端的解码。

---

## 三、配置项设计

新增 3 个配置项（写入 `app_cmspro_clineproxy_settings` 表，后台可调，默认值同步到 `Config/clineproxy.php` 与 `.env`）：

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| `heartbeat_interval` | `10` | 活跃心跳间隔（秒），仅空读超过该间隔时发送 `: thinking`，0=禁用心跳 |
| `first_byte_timeout` | `10` | 首字节超时（秒），超过判「上游响应超时」，0=禁用 |
| `long_task_threshold` | `60` | 长流预警阈值（秒），超过发一次 `event: notice`，0=禁用预警 |

对应 `.env` 环境变量：

```ini
CLINEPROXY_HEARTBEAT_INTERVAL=10
CLINEPROXY_FIRST_BYTE_TIMEOUT=10
CLINEPROXY_LONG_TASK_THRESHOLD=60
```

同步更新：
- `Config/clineproxy.php`：新增 3 个配置键
- `Install.php` `seedDefaultConfigs()`：新增 3 个默认配置
- `SettingController::ALLOWED_KEYS`：新增 3 个键（白名单）
- 应用文档：配置参数表 + `.env` 示例 + 更新日志

---

## 四、代码改造点

### 4.1 `Services/ClineApiClient.php` — `parseSseStream()`

**改造**：
1. 心跳逻辑：从「空读 15s 发 `: keep-alive`」改为「空读超过 `heartbeat_interval`（默认 10s）发 `: thinking {elapsed}s`」，心跳内容升级并携带已耗时
2. 首字节超时：`$lastDataAt` 初值逻辑调整——首字节等待纳入 `first_byte_timeout` 判定（与 `read_timeout` 取较小值生效）
3. 长流预警：新增 `$longTaskThreshold` 参数与 `$longTaskNotified` 标志，流时长达阈值时通过回调发送一次 `event: notice`
4. 心跳与预警通过**可选回调**（`$onHeartbeat`、`$onLongTask`）解耦，避免硬编码 echo

**方法签名调整**：

```php
public function parseSseStream(
    StreamInterface $body,
    ?callable $onChunk,
    ?callable $onHeartbeat = null,   // 心跳回调：接收 elapsed 秒数
    ?callable $onLongTask = null     // 长流预警回调：接收 elapsed 秒数
): array
```

### 4.2 `Services/ProxyService.php` — `doStreamChat()` / `streamChatCompletions()`

**改造**：
1. `doStreamChat()` 中调用 `parseSseStream` 时传入心跳/预警回调：
   - 心跳回调：输出 `: thinking {elapsed}s\n\n` + `flush()`
   - 预警回调：输出 `event: notice\ndata: {...}\n\n` + `flush()`（仅一次）
2. 心跳/预警均需在**输出回调内**与 chunk 输出共用 `$hasOutput` 逻辑（心跳注释行不算 `$hasOutput`，只有 `data:` chunk 才算——保持现有"已输出 chunk 后不切号重试"语义）

### 4.3 配置读取

`Config/clineproxy.php` 新增 3 键，代码中通过 `config('apps.cmspro.clineproxy.xxx', 默认值)` 读取。

---

## 五、错误处理与边界

| 场景 | 行为 |
|------|------|
| `heartbeat_interval=0` | 禁用心跳（不发注释行），保持静默 |
| `first_byte_timeout=0` | 禁用首字节超时检测（退回现行为） |
| `long_task_threshold=0` | 禁用长流预警 |
| `first_byte_timeout` > `read_timeout` | 取 `read_timeout` 生效（首字节等待不超 read_timeout） |
| 心跳/预警发送失败（客户端断开） | `connection_aborted()` 检测到即退出循环，不影响主流程 |
| 上游在首字节超时后返回数据 | 按超时处理（已判定失败），避免竞态 |

---

## 六、测试方案

新增 `Tests/Feature/StreamHeartbeatTest.php`，覆盖：

| 用例 | 断言 |
|------|------|
| 心跳注释行格式 | 输出包含 `: thinking` 且以 `\n\n` 结尾 |
| 心跳间隔生效 | 模拟长时间无数据，心跳按配置间隔发送 |
| 首字节超时报错 | 模拟首数据前超时，输出 `event: error` + `upstream_timeout` + `[DONE]` |
| 首字节超时禁用 | `first_byte_timeout=0` 时退回现行为 |
| 长流预警 | 流时长 ≥ 阈值时输出一次 `event: notice`（仅一次） |
| 长流预警禁用 | `long_task_threshold=0` 时不输出 |
| 心跳不影响 hasOutput 语义 | 仅心跳注释行不算已输出，失败仍可切号重试 |

现有 `StreamFailoverTest` 7 用例回归不破坏。

---

## 七、影响评估

| 维度 | 评估 |
|------|------|
| 架构 | 纯 PHP 改造，不动架构、不动 Go |
| 兼容性 | 心跳为 SSE 注释行（标准忽略）；预警为自定义 `event: notice`（标准字段，未知类型跳过），不破坏 OpenAI 兼容 |
| 性能 | 心跳每 10s 一条注释行，开销可忽略 |
| 风险 | 低；改动集中在 `parseSseStream` 与 `doStreamChat` 两处 |
| 文档 | 应用文档更新配置参数表、`.env` 示例、更新日志 |

---

## 八、验收标准

1. 新增 3 配置项可在后台「配置管理」修改并生效
2. 心跳注释行每 `heartbeat_interval` 秒发送（可用 curl -N 观察）
3. 首字节超时输出明确错误（`upstream_timeout`）而非无限等待
4. 长流 ≥ 阈值时输出一次 `event: notice`
5. `StreamHeartbeatTest` 全部通过，`StreamFailoverTest` 无回归
6. 文档同步更新

---

## 九、版本记录

| 版本 | 日期 | 说明 |
|------|------|------|
| 1.0.0 | 2026-08-19 | 初始设计（方案 B：PHP 侧流式体验增强） |
