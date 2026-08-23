# AI 开发助手 ask_user 选项交互 实现计划

> **面向 AI 代理的工作者：** 必需子技能：使用 superpowers:subagent-driven-development（推荐）或 superpowers:executing-plans 逐任务实现此计划。步骤使用复选框（`- [ ]`）语法来跟踪进度。

**目标：** 新增 `ask_user` 工具，AI 询问用户时前端渲染单选/多选交互卡片，用户点选锁定 → 补充文字 → 发送，AI 下一轮续答。

**架构：** 方案 1（ask_user 工具 + 下一轮续答）。工具执行无副作用直接返回；复用现有 tool_call/tool_result SSE 事件透传；前端在活动时间线渲染专用交互卡片（流式可交互 / 历史回填只读）；选择内容以 `[选择] header：label` 文本进入下一轮用户消息，不改会话表结构。

**技术栈：** Laravel 11 / PHP 8.1+ / jQuery + Layui 前端 / PHPUnit（TestCase 基类）

**规格文档：** `docs/superpowers/specs/2026-08-15-aidev-ask-user-design.md`

**代码根目录：** `e:\wwwroot\cmspro\code`（下文相对路径均基于此）

**Git 说明：** 计划含 commit 步骤；若用户未要求提交，执行时跳过 commit 步骤即可。

---

## 文件结构

| 文件 | 操作 | 职责 |
|------|------|------|
| `app/Apps/CmsproAidev/Services/ToolService.php` | 修改 | 工具定义 + 执行分支 |
| `app/Apps/CmsproAidev/Config/aidev.php` | 修改 | 系统提示词新增「用户交互」章节 |
| `app/Apps/CmsproAidev/Views/Admin/index.blade.php` | 修改 | 交互卡片渲染（流式/历史）、点选与确认逻辑、样式 |
| `tests/Feature/AskUserToolTest.php` | 新建 | 工具参数校验与定义注册测试 |
| `app/Apps/CmsproAidev/manifest.json` | 修改 | 版本 2.7.4 → 2.7.5 |
| `app/Apps/CmsproAidev/doc/CmsPro-AI开发助手应用文档.md` | 修改 | 工具清单 + 功能说明 + 版本历史 1.6.5 |

零改动确认：`AidevService.php`（可用工具清单由 getToolDefinitions 自动遍历生成）、`AidevApiController.php`（tool_call/tool_result 事件透传已存在）、数据库结构（无新表新列）。

---

### 任务 1：后端 ask_user 工具（TDD）

**文件：**
- 测试（新建）：`tests/Feature/AskUserToolTest.php`
- 修改：`app/Apps/CmsproAidev/Services/ToolService.php`

- [ ] **步骤 1.1：编写失败的测试**

新建 `tests/Feature/AskUserToolTest.php`：

```php
<?php

namespace Tests\Feature;

use App\Apps\CmsproAidev\Services\ToolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * ask_user 选项交互工具测试
 * 覆盖：正常询问返回、choices 数量边界（<2 / >4）、label 缺失、
 *       question 缺失、工具定义注册
 */
class AskUserToolTest extends TestCase
{
    use RefreshDatabase;

    private ToolService $toolService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->toolService = new ToolService();
    }

    private function validArgs(): array
    {
        return [
            'question' => '使用哪种数据库？',
            'header' => '存储方案',
            'choices' => [
                ['label' => 'MySQL', 'description' => '关系型，适合结构化数据'],
                ['label' => 'SQLite', 'description' => '轻量单文件'],
            ],
            'multi_select' => false,
        ];
    }

    public function test_ask_user_returns_success_with_choice_count(): void
    {
        $result = $this->toolService->executeTool('ask_user', $this->validArgs(), 0);

        $this->assertTrue($result['success'], '正常询问应成功：' . ($result['error'] ?? ''));
        $this->assertStringContainsString('2 个选项', (string) $result['result']['message']);
        $this->assertStringContainsString('单选', (string) $result['result']['message']);
    }

    public function test_ask_user_rejects_empty_question(): void
    {
        $args = $this->validArgs();
        $args['question'] = '';

        $result = $this->toolService->executeTool('ask_user', $args, 0);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('question', (string) $result['error']);
    }

    public function test_ask_user_rejects_less_than_two_choices(): void
    {
        $args = $this->validArgs();
        array_pop($args['choices']);

        $result = $this->toolService->executeTool('ask_user', $args, 0);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('2-4', (string) $result['error']);
    }

    public function test_ask_user_rejects_more_than_four_choices(): void
    {
        $args = $this->validArgs();
        $args['choices'] = [
            ['label' => 'A'], ['label' => 'B'], ['label' => 'C'],
            ['label' => 'D'], ['label' => 'E'],
        ];

        $result = $this->toolService->executeTool('ask_user', $args, 0);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('最多 4', (string) $result['error']);
    }

    public function test_ask_user_rejects_choice_without_label(): void
    {
        $args = $this->validArgs();
        $args['choices'][1] = ['description' => '缺少 label'];

        $result = $this->toolService->executeTool('ask_user', $args, 0);

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('label', (string) $result['error']);
    }

    public function test_ask_user_registered_in_tool_definitions(): void
    {
        $names = array_column(
            array_column($this->toolService->getToolDefinitions(), 'function'),
            'name'
        );

        $this->assertContains('ask_user', $names);
    }
}
```

- [ ] **步骤 1.2：运行测试验证失败**

```
cd e:\wwwroot\cmspro\code
php artisan test --filter=AskUserToolTest
```

预期：FAIL —— `test_ask_user_returns_success_with_choice_count` 报「未知工具：ask_user」，`test_ask_user_registered_in_tool_definitions` 断言失败（定义未注册）。

- [ ] **步骤 1.3：实现工具定义与执行分支**

修改 `app/Apps/CmsproAidev/Services/ToolService.php`：

① `getToolDefinitions()` 返回数组的末尾（`todo_write` 定义之后，若该定义在此方法内；否则在最后一个工具定义之后）追加：

```php
[
    'type' => 'function',
    'function' => [
        'name' => 'ask_user',
        'description' => '向用户提出问题并给出选项（单选/多选）。适用于：需求歧义、技术选型、破坏性操作确认。调用后本轮对话结束，等待用户选择后继续。',
        'parameters' => [
            'type' => 'object',
            'properties' => [
                'question' => [
                    'type' => 'string',
                    'description' => '问题正文，完整清晰',
                ],
                'header' => [
                    'type' => 'string',
                    'description' => '短标签，不超过12字符',
                ],
                'choices' => [
                    'type' => 'array',
                    'description' => '选项列表，2-4 项',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'label' => [
                                'type' => 'string',
                                'description' => '选项标题，1-5 词',
                            ],
                            'description' => [
                                'type' => 'string',
                                'description' => '选项说明，可选',
                            ],
                        ],
                        'required' => ['label'],
                    ],
                ],
                'multi_select' => [
                    'type' => 'boolean',
                    'description' => '是否多选，默认 false',
                ],
            ],
            'required' => ['question', 'choices'],
        ],
    ],
],
```

② `executeTool()` 方法内，`$projectFreeTools` 数组追加 `'ask_user'`（该工具无需项目路径解析）：

```php
$projectFreeTools = ['run_command', 'php_sandbox', 'http_request', 'db_query', 'ask_user'];
```

③ `match ($toolName)` 分支追加（`'todo_write' => ...` 之后）：

```php
'ask_user' => $this->executeAskUser($arguments),
```

④ 类内新增私有方法（放在 `executeTodoWrite` 方法之后）：

```php
/**
 * 向用户提出选项询问（ask_user）
 * 工具本身无副作用：校验参数后返回提示信息，
 * 交互卡片由前端依据 tool_call 事件参数渲染
 */
private function executeAskUser(array $arguments): array
{
    $question = trim((string) ($arguments['question'] ?? ''));
    if ($question === '') {
        return ['success' => false, 'error' => 'question 不能为空'];
    }

    $choices = $arguments['choices'] ?? [];
    if (!is_array($choices) || count($choices) < 2) {
        return ['success' => false, 'error' => 'choices 必须为 2-4 项的数组'];
    }
    if (count($choices) > 4) {
        return ['success' => false, 'error' => 'choices 最多 4 项'];
    }
    foreach ($choices as $i => $choice) {
        $label = is_array($choice) ? trim((string) ($choice['label'] ?? '')) : '';
        if ($label === '') {
            return ['success' => false, 'error' => '第 ' . ($i + 1) . ' 个选项缺少 label'];
        }
    }

    $count = count($choices);
    $multi = !empty($arguments['multi_select']);

    return [
        'success' => true,
        'result' => [
            'message' => sprintf(
                '已向用户展示 %d 个选项（%s），等待选择后继续',
                $count,
                $multi ? '多选' : '单选'
            ),
        ],
    ];
}
```

- [ ] **步骤 1.4：运行测试验证通过**

```
php artisan test --filter=AskUserToolTest
```

预期：PASS，6 个用例全部通过。

- [ ] **步骤 1.5：（可选，用户要求时）Commit**

```
git add tests/Feature/AskUserToolTest.php app/Apps/CmsproAidev/Services/ToolService.php
git commit -m "feat(aidev): 新增 ask_user 选项交互工具"
```

---

### 任务 2：系统提示词「用户交互」章节

**文件：**
- 修改：`app/Apps/CmsproAidev/Config/aidev.php`

- [ ] **步骤 2.1：插入章节**

在 `Config/aidev.php` 系统提示词 heredoc 中「## 工作原则」章节（约 L26-31）之后、「## 〇、最高优先级规则」之前插入：

```
## 用户交互（ask_user）

遇到以下情况必须先调用 ask_user 向用户提问（给出 2-4 个选项），禁止擅自假设：
1. 需求存在多种解读且影响实现方向
2. 技术选型存在明显权衡（如存储方案、是否引入新依赖）
3. 破坏性操作（删除文件、覆盖大量代码、数据库结构变更）

调用 ask_user 后本轮回复即结束，等待用户选择并补充说明后再继续执行。用户的回复以「[选择] 标签：选项」开头，其后可能附带补充说明文字。
```

- [ ] **步骤 2.2：语法校验**

```
php -l app\Apps\CmsproAidev\Config\aidev.php
```

预期：`No syntax errors detected`。

---

### 任务 3：前端流式渲染与交互

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/index.blade.php`

- [ ] **步骤 3.1：toolMeta 注册与选项缓存容器**

在 `toolMeta` 对象（约 L1252-1264）末尾 `db_query` 行后追加：

```js
ask_user:       { icon: 'fa-question-circle', verb: '询问用户',     target: null }
```

（注意上一行 `db_query` 行尾补逗号。）

在 `toolMeta` 对象同级（其后）新增属性：

```js
// ask_user 选项缓存：call_id → choices 数组（避免将原始 label 编码进 HTML 属性）
askUserChoices: {},
```

- [ ] **步骤 3.2：新增卡片渲染函数**

在 `formatToolDoneLabel` 方法之前新增：

```js
/**
 * 渲染 ask_user 交互卡片
 * @param {string} callId 工具调用ID
 * @param {Object} args {question, header, choices, multi_select}
 * @param {boolean} interactive true=流式可交互，false=历史回填只读
 * @returns {string} 卡片 HTML
 */
renderAskUserCard: function(callId, args, interactive) {
    var self = this;
    var choices = Array.isArray(args.choices) ? args.choices : [];
    var header = self.escapeHtml(args.header || '请选择');
    var multi = !!args.multi_select;
    var question = self.escapeHtml(args.question || '');

    var html = '<div class="ask-user-card ' + (interactive ? 'interactive' : 'readonly') + '" data-call-id="' + self.escapeHtml(String(callId)) + '" data-multi="' + (multi ? 1 : 0) + '">' +
        '<div class="ask-user-head">' +
        '<i class="fa fa-question-circle"></i>' +
        '<span class="ask-user-header-tag">' + header + '</span>' +
        '<span class="ask-user-status">' + (interactive ? '等待选择' : '已询问') + '</span>' +
        '</div>' +
        '<div class="ask-user-question">' + question + '</div>' +
        '<div class="ask-user-choices">';
    $.each(choices, function(i, c) {
        var label = self.escapeHtml(c.label || ('选项' + (i + 1)));
        var desc = c.description ? '<span class="ask-user-choice-desc">' + self.escapeHtml(c.description) + '</span>' : '';
        html += '<div class="ask-user-choice" data-index="' + i + '">' +
            '<i class="fa ' + (multi ? 'fa-square-o' : 'fa-circle-o') + '"></i>' +
            '<span class="ask-user-choice-label">' + label + '</span>' + desc +
            '</div>';
    });
    html += '</div>';
    if (interactive) {
        html += '<div class="ask-user-other"><i class="fa fa-pencil"></i> 其他（点击输入框自由输入）</div>' +
            '<div class="ask-user-footer">' +
            '<span class="ask-user-selected"></span>' +
            '<button type="button" class="ask-user-confirm" disabled>确认选择</button>' +
            '</div>';
    }
    html += '</div>';
    return html;
},
```

- [ ] **步骤 3.3：流式 tool_call / tool_result 分支接线**

① `tool_call` 分支（约 L1940，`todo_write` 跳过逻辑之后）追加：

```js
// ask_user 单独渲染为交互卡片，不进通用工具面板
if (evt.name === 'ask_user') {
    collapseThinking();
    var $msgEl = $('#' + streamId);
    if (!$msgEl.find('.tool-calls-container').length) {
        $msgEl.find('.msg-content').before('<div class="tool-calls-container" id="tool-calls-' + streamId + '"></div>');
    }
    self.askUserChoices[evt.call_id] = Array.isArray(evt.arguments && evt.arguments.choices) ? evt.arguments.choices : [];
    $('#tool-calls-' + streamId).append(self.renderAskUserCard(evt.call_id, evt.arguments || {}, true));
    self.scrollToBottom();
    return;
}
```

② `tool_result` 分支（约 L1978，`todo_write` 跳过逻辑之后）追加：

```js
// ask_user 结果：卡片状态更新为已询问
if (evt.name === 'ask_user') {
    var $askCard = $('#' + streamId + ' .ask-user-card[data-call-id="' + evt.call_id + '"]');
    if ($askCard.length && !$askCard.hasClass('locked')) {
        $askCard.find('.ask-user-status').html('<i class="fa fa-check-circle text-success"></i> 已询问');
    }
    return;
}
```

- [ ] **步骤 3.4：新增交互事件（点选/确认/其他）**

在页面事件绑定区域（`$('#messageInput').on('keydown', ...)` 绑定附近）追加三段委托事件：

```js
// ===== ask_user 交互卡片：选项点选 =====
$(document).on('click', '.ask-user-card.interactive .ask-user-choice', function() {
    var $card = $(this).closest('.ask-user-card');
    if ($card.hasClass('locked')) { return; }
    var $choice = $(this);
    var multi = $card.data('multi') === 1;
    if (multi) {
        $choice.toggleClass('selected');
        $choice.find('> i').attr('class', 'fa ' + ($choice.hasClass('selected') ? 'fa-check-square-o' : 'fa-square-o'));
    } else {
        $card.find('.ask-user-choice').removeClass('selected').find('> i').attr('class', 'fa fa-circle-o');
        $choice.addClass('selected').find('> i').attr('class', 'fa fa-dot-circle-o');
    }
    var selCount = $card.find('.ask-user-choice.selected').length;
    $card.find('.ask-user-selected').text(selCount > 0 ? '已选 ' + selCount + ' 项' : '');
    $card.find('.ask-user-confirm').prop('disabled', selCount === 0);
});

// ===== ask_user 交互卡片：确认选择 → 锁定卡片并填入回复区 =====
$(document).on('click', '.ask-user-card.interactive .ask-user-confirm', function() {
    var $card = $(this).closest('.ask-user-card');
    if ($card.hasClass('locked')) { return; }
    var callId = String($card.data('call-id'));
    var choices = aidev.askUserChoices[callId] || [];
    var header = $card.find('.ask-user-header-tag').text() || '请选择';
    var labels = [];
    $card.find('.ask-user-choice.selected').each(function() {
        var idx = $(this).data('index');
        if (choices[idx] && choices[idx].label) { labels.push(String(choices[idx].label)); }
    });
    if (!labels.length) { return; }

    // 锁定卡片
    $card.addClass('locked');
    $card.find('.ask-user-choice').addClass('disabled');
    $card.find('.ask-user-confirm, .ask-user-other, .ask-user-selected').remove();
    $card.find('.ask-user-status').html('<i class="fa fa-check-circle text-success"></i> 已选择');

    // 组装结构化文本填入回复区（可继续补充文字）
    var text = '[选择] ' + header + '：';
    if (labels.length === 1) {
        text += labels[0];
    } else {
        text += '\n' + labels.map(function(l) { return '- ' + l; }).join('\n');
    }
    var input = $('#messageInput');
    var existing = $.trim(input.val());
    input.val((existing ? existing + '\n\n' : '') + text + '\n').trigger('input');
    input[0].focus();
    var len = input.val().length;
    input[0].setSelectionRange(len, len);
    delete aidev.askUserChoices[callId];
});

// ===== ask_user 交互卡片：其他（自由输入）→ 聚焦输入框 =====
$(document).on('click', '.ask-user-card.interactive .ask-user-other', function() {
    var $card = $(this).closest('.ask-user-card');
    if ($card.hasClass('locked')) { return; }
    $('#messageInput')[0].focus();
});
```

- [ ] **步骤 3.5：追加卡片样式**

在 `index.blade.php` 现有 `<style>` 块中（`.tool-call-panel` 相关样式之后）追加：

```css
/* ===== ask_user 交互卡片 ===== */
.ask-user-card { margin: 8px 0; border: 1px solid #91caff; border-radius: 8px; background: #f0f7ff; overflow: hidden; }
.ask-user-card.readonly { border-color: var(--border, #ebeef5); background: #fafafa; }
.ask-user-head { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border-bottom: 1px solid var(--border, #ebeef5); color: #1677ff; font-size: 13px; font-weight: 600; }
.ask-user-head .fa { font-size: 15px; }
.ask-user-header-tag { background: #e6f4ff; border: 1px solid #91caff; border-radius: 3px; padding: 1px 8px; font-size: 12px; }
.ask-user-status { margin-left: auto; font-size: 12px; font-weight: 400; color: #999; }
.ask-user-question { padding: 12px 14px 4px; font-size: 14px; color: #333; font-weight: 500; }
.ask-user-choices { padding: 8px 14px; display: flex; flex-direction: column; gap: 6px; }
.ask-user-choice { display: flex; align-items: baseline; gap: 8px; padding: 8px 12px; border: 1px solid var(--border, #ebeef5); border-radius: 6px; background: #fff; cursor: pointer; transition: border-color .15s, background .15s; }
.ask-user-card.interactive .ask-user-choice:hover { border-color: #1677ff; }
.ask-user-choice.selected { border-color: #1677ff; background: #e6f4ff; }
.ask-user-choice.selected > i { color: #1677ff; }
.ask-user-choice > i { width: 16px; color: #bbb; }
.ask-user-choice.disabled { cursor: default; opacity: .55; }
.ask-user-choice-label { font-size: 13px; color: #333; }
.ask-user-choice-desc { font-size: 12px; color: #999; }
.ask-user-other { margin: 0 14px; padding: 8px 12px; border: 1px dashed #bbb; border-radius: 6px; color: #666; font-size: 13px; cursor: pointer; }
.ask-user-card.interactive .ask-user-other:hover { border-color: #1677ff; color: #1677ff; }
.ask-user-footer { display: flex; align-items: center; justify-content: flex-end; gap: 12px; padding: 10px 14px; }
.ask-user-selected { font-size: 12px; color: #1677ff; }
.ask-user-confirm { padding: 5px 16px; border: none; border-radius: 4px; background: #1677ff; color: #fff; font-size: 13px; cursor: pointer; }
.ask-user-confirm:disabled { background: #bbb; cursor: not-allowed; }
.ask-user-card.locked .ask-user-choices { padding-bottom: 12px; }
```

- [ ] **步骤 3.6：清理缓存并语法冒烟**

```
php artisan view:clear
```

浏览器打开 `http://www.cmspro.com/admin/cmspro/aidev`，控制台执行注入冒烟：

```js
var c = aidev.renderAskUserCard('smoke_1', {question:'冒烟测试：选哪个？', header:'冒烟', multi_select:false, choices:[{label:'选项A',description:'说明A'},{label:'选项B'}]}, true);
$('.chat-messages').append(c);
```

预期：卡片渲染正常；点「选项A」变高亮、确认按钮激活；点「确认选择」后卡片锁定、`#messageInput` 出现 `[选择] 冒烟：选项A` 且光标在末尾；控制台无 JS 报错。测试后 `$('.ask-user-card').remove()` 清理。

---

### 任务 4：历史回填只读渲染

**文件：**
- 修改：`app/Apps/CmsproAidev/Views/Admin/index.blade.php`

- [ ] **步骤 4.1：restoreToolPanels 分支**

`restoreToolPanels`（约 L814）的 `$.each(logs, function(i, log) {` 循环内，`todo_write` 跳过逻辑之后追加：

```js
// ask_user 渲染为只读交互卡片（不进通用工具面板）
if (log.name === 'ask_user') {
    var askId = log.call_id || ('hist_' + msgId + '_' + i);
    panelsHtml += self.renderAskUserCard(askId, log.arguments || {}, false);
    return;
}
```

- [ ] **步骤 4.2：浏览器验证历史回填**

继续任务 3.6 的会话，刷新页面进入含 ask_user 调用的会话（若库中暂无，可先用注入方式在历史渲染容器验证 readonly 卡片样式），确认：
- 只读卡片渲染（选项全部禁用灰显、无确认按钮、无 hover 效果）
- 点击选项无任何响应、控制台无报错

---

### 任务 5：全量回归测试

- [ ] **步骤 5.1：应用相关回归**

```
cd e:\wwwroot\cmspro\code
php artisan test --filter="CmsproAidev|AidevModel|FileChange|SoloAlignment|StreamError|InstallSeed|ToolPath|ToolEnvironment|BuiltinModel|AskUserTool"
```

预期：全部通过（此前基线 83 通过 + 1 skipped，新增 AskUserToolTest 6 用例）。

- [ ] **步骤 5.2：真实对话端到端（可选，人工触发）**

浏览器对话页发送：「请调用 ask_user 询问我使用哪种数据库，给 MySQL 和 SQLite 两个选项」。预期：AI 调用工具 → 卡片出现 → 点选 SQLite → 确认 → 补充文字「数据量不大」→ 发送 → AI 正常续答。

---

### 任务 6：版本与文档收尾

**文件：**
- 修改：`app/Apps/CmsproAidev/manifest.json`
- 修改：`app/Apps/CmsproAidev/doc/CmsPro-AI开发助手应用文档.md`

- [ ] **步骤 6.1：manifest 版本提升**

`"version": "2.7.4"` → `"version": "2.7.5"`。

- [ ] **步骤 6.2：文档更新**

① 文档头版本行：`1.6.4 | 应用版本 2.7.4` → `1.6.5 | 应用版本 2.7.5`。

② 工具清单章节：新增 `ask_user` 行（类型：交互；说明：向用户提出单选/多选问题，卡片渲染，选择结果进入下一轮）。

③ 功能说明：在对话功能相关章节新增「选项交互」小节，描述交互流程（AI 调用 → 卡片点选 → 锁定 → 补充文字 → 发送 → 续答）与历史回填只读行为。

④ 版本历史表首行追加：

```
| 1.6.5 | 2026-08-15 | 新增 ask_user 选项交互（应用 2.7.5）：AI 遇需求歧义/技术选型/破坏性操作时调用 ask_user 工具给出 2-4 个单选/多选选项，前端渲染交互卡片（点选锁定 → 内容以「[选择] 标签：选项」填入回复区可补充文字 → 发送续答），历史回填只读展示；系统提示词新增「用户交互」章节约束调用时机。工具执行零副作用直接返回；复用 tool_call/tool_result 事件透传，控制器与数据结构零改动。测试：AskUserToolTest 6 用例（正常返回/choices 边界/label 校验/定义注册）。 |
```

- [ ] **步骤 6.3：（可选，用户要求时）Commit**

```
git add app/Apps/CmsproAidev/Config/aidev.php app/Apps/CmsproAidev/Views/Admin/index.blade.php app/Apps/CmsproAidev/manifest.json app/Apps/CmsproAidev/doc/CmsPro-AI开发助手应用文档.md
git commit -m "feat(aidev): ask_user 选项交互卡片与提示词约束"
```

---

## 自检记录

1. **规格覆盖度**：规格 4.1（定义）→ 任务 1.3①；4.2（执行校验）→ 任务 1.3④；4.3（SSE 透传零改动）→ 已在文件结构声明；4.4（可交互卡片/点选/锁定/填入）→ 任务 3.2-3.5；4.5（发送与上下文）→ 任务 3.4 确认逻辑（纯前端文本，无后端改动）；4.6（系统提示词）→ 任务 2.1；历史回填只读 → 任务 4.1；测试策略 → 任务 1.1 / 5.1 / 5.2；文档版本 → 任务 6。无遗漏。
2. **占位符扫描**：无「待定/TODO/类似任务N」；所有代码步骤含完整代码。
3. **类型一致性**：`askUserChoices`（任务 3.1 定义 / 3.3 写入 / 3.4 读取并 delete）一致；`renderAskUserCard(callId, args, interactive)`（3.2 定义 / 3.3、4.1 调用）签名一致；CSS 类名与 HTML（3.2/3.4/3.5）逐一对应；`executeAskUser`（1.3④ 定义 / 1.3③ 分支引用）一致。
