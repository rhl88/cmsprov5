# AI 开发助手 ask_user 选项交互设计

> 日期：2026-08-15
> 应用：cmspro.aidev（AI开发助手）
> 状态：已批准（方案 1：ask_user 工具 + 下一轮续答）

## 一、背景与目标

当前 AI 开发助手对话中，AI 遇到需求歧义、技术选型分歧、破坏性操作确认等场景时，只能输出纯文本提问，用户需自由输入回答。业界主流工具（Trae、Claude Code 等）均支持结构化选项交互：AI 提问时给出单选/多选卡片，用户点选后可补充文字再发送。

目标：新增 `ask_user` 工具，AI 主动调用后前端渲染交互卡片（单选/多选），用户点选锁定 → 补充文字 → 发送，AI 下一轮拿到「选项 + 补充」继续执行。

非目标（Out of Scope）：
- 不做流内挂起等待（单轮闭环），避免长连接风险
- 不做选项卡片的服务端持久化状态（选项是否已回答由前端卡片状态表达，历史回填只读展示）
- 不修改现有 11 个工具的行为

## 二、方案对比（已选定方案 1）

| 方案 | 思路 | 结论 |
|------|------|------|
| **1. ask_user 工具 + 下一轮续答（选定）** | 工具执行即返回，本轮流结束；前端渲染卡片；用户选择作为下一轮用户消息发送 | 复用现有工具调用架构（定义/执行/SSE/时间线/历史回填），改动小、天然支持断线与回填；代价是 AI 需两轮 |
| 2. SSE 流内挂起等待 | 工具执行时后端轮询 Redis 等待用户选择，同轮续跑 | 长连接挂起不可控（代理超时/断开），与每轮独立请求架构冲突，风险高，否决 |
| 3. 提示词约定输出标记 | AI 输出特殊 JSON 块前端解析 | 依赖模型自觉、不可靠、无工具语义，否决 |

## 三、整体流程

```
AI 调用 ask_user(question, header, choices, multi_select)
  → ToolService 返回结果："已向用户展示 N 个选项，等待选择后继续"
  → 控制器透传 tool_call SSE 事件（现有链路，无新增事件类型）
  → 前端活动时间线检测 name=ask_user，渲染交互卡片（可交互态）
  → 本轮流结束
用户点选项 → 卡片锁定选中态（其余变灰禁用）
  → 选中内容组装为结构化文本填入回复区
  → 用户可补充文字 → 点发送
  → 作为普通用户消息进入下一轮，AI 上下文含「选择 + 补充」继续执行
历史回填 → 同样渲染卡片但为只读态（不响应点击）
```

## 四、详细设计

### 4.1 工具定义（ToolService::getToolDefinitions）

新增 `ask_user`：

```php
[
    'type' => 'function',
    'function' => [
        'name' => 'ask_user',
        'description' => '向用户提出问题并给出选项（单选/多选）。适用于：需求歧义、技术选型、破坏性操作确认。调用后本轮对话结束，等待用户选择。',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'question' => ['type' => 'string', 'description' => '问题正文，完整清晰'],
                'header' => ['type' => 'string', 'description' => '短标签，不超过12字符'],
                'choices' => [
                    'type' => 'array',
                    'description' => '选项列表，2-4 项',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'label' => ['type' => 'string', 'description' => '选项标题，1-5 词'],
                            'description' => ['type' => 'string', 'description' => '选项说明，可选'],
                        ],
                        'required' => ['label'],
                    ],
                ],
                'multi_select' => ['type' => 'boolean', 'description' => '是否多选，默认 false'],
            ],
            'required' => ['question', 'choices'],
        ],
    ],
],
```

### 4.2 工具执行（ToolService::executeTool 分支）

- 新增 `case 'ask_user'`：校验参数（question 非空；choices 2-4 项；每项 label 非空）后直接返回成功结果，不产生副作用：
  ```php
  ['success' => true, 'result' => ['message' => sprintf('已向用户展示 %d 个选项，等待选择后继续', count($choices))]]
  ```
- 参数非法时返回现有格式的错误结果（success=false + 指引信息），与其它工具错误处理一致。

### 4.3 SSE 事件流（无新增事件类型）

- `tool_call` 事件已携带 `name` + `arguments`（含 question/header/choices/multi_select），前端可直接渲染卡片。
- `tool_result` 事件照常透传（"已向用户展示 N 个选项…"），时间线面板折叠摘要显示。
- 控制器与事件格式零改动。

### 4.4 前端渲染（index.blade.php）

**可交互态（流式期间）：**
- 在活动时间线（.tool-calls-container）检测 `tool_call.name === 'ask_user'` 时渲染交互卡片（与工具面板同位置同构）：
  - 问题标题（question）+ header 徽标
  - 选项按钮列表：单选=圆点图标，多选=方框图标；每项显示 label + description（灰字小号）
  - 尾部固定「其他」项：点击聚焦输入框（不锁定卡片，供自由输入）
- 点击选项：单选再次点击可换选；多选可增减。卡片底部出现「已选：xxx」提示与「确认选择」按钮。
- 点击「确认选择」：卡片锁定（选中项高亮、未选项变灰禁用、按钮消失），选中内容组装为结构化文本填入回复区：
  ```
  [选择] 数据库：MySQL 8.0（多选时多行拼接）
  ```
  光标置于文本下方，供补充说明。
- 用户发送后：卡片保持锁定态展示（该轮已回答）。

**只读态（历史回填）：**
- 历史消息中的 ask_user tool_call 同样渲染卡片结构，但全部选项禁用、无确认按钮、无 hover 效果，仅作过程记录展示。

### 4.5 发送与上下文

- 选择内容作为普通用户消息文本发送（`[选择] header：label` 格式 + 用户补充文字），不新增消息类型、不改动会话表结构。
- AI 下一轮上下文自然可见 tool_call（问题）与用户回复（答案），无需额外状态传递。

### 4.6 系统提示词（Config/aidev.php）

在系统提示词中新增「用户交互」章节：

> 当遇到以下情况必须先调用 ask_user 询问用户，禁止擅自假设：
> 1. 需求存在多种解读且影响实现方向
> 2. 技术选型存在明显权衡（如存储方案、是否引入新依赖）
> 3. 破坏性操作（删除文件、覆盖大量代码、数据库变更）
> 询问后本轮结束，等待用户选择与补充后再继续。

同时在「可用工具」清单中登记（该清单由 AidevService 自动遍历 getToolDefinitions 生成，零改动）。

## 五、测试策略

| 层 | 用例 |
|----|------|
| 单元（ToolService） | ask_user 正常返回成功消息；choices 少于 2 项报错；choices 超过 4 项报错；label 缺失报错；question 缺失报错 |
| 功能（SSE 透传） | tool_call 事件含完整 ask_user 参数透传到前端（复用现有事件测试模式） |
| 浏览器实测 | 流式渲染卡片可点选/锁定/填入回复区；多选行为；「其他」项聚焦输入框；历史回填只读态；发送后 AI 下一轮正常续答 |

## 六、涉及文件

| 文件 | 改动 |
|------|------|
| app/Apps/CmsproAidev/Services/ToolService.php | getToolDefinitions 新增定义；executeTool 新增分支与参数校验 |
| app/Apps/CmsproAidev/Config/aidev.php | 系统提示词新增「用户交互」章节 |
| app/Apps/CmsproAidev/Views/Admin/index.blade.php | ask_user 卡片渲染（流式 + 历史回填）、点选/锁定/填入逻辑、样式 |
| tests/.../AskUserToolTest.php（新增） | 参数校验与返回结构用例 |
| app/Apps/CmsproAidev/doc/CmsPro-AI开发助手应用文档.md | 功能说明与版本历史 |
| manifest.json | 版本号提升 |
