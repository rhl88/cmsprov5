# CmsproAidev 参考宝塔面板 AI 全量加强 — 设计方案

> 版本：v1.0 | 日期：2026-08-19
> 应用：`cmspro.aidev`（当前 2.7.5）
> 参考：宝塔面板 AI 代码（`e:\wwwroot\cmspro\baotacode\panel`）

## 一、背景与定位

用户要求参考宝塔面板的 AI 的 UI 与功能对 CmsproAidev 进行全量加强。已完整打包宝塔面板代码并定位相关文件（`aiModel.py`、`ai_site.py`、`panel-view-ai.js`、`terminal-ai.js`、`mod/project/agent/` 等）。

**关键定位差异**：CmsproAidev 是「CmsPro 应用开发助手」（生成符合 CmsPro 规范的应用代码），宝塔 AI 是「服务器面板助手」（建站/运维/域名/Nginx/SSL）。两者定位不同，**不能全盘照搬**——宝塔的 AI 建站、域名管理、SSL、额度充值、服务器诊断等是面板专属，不适合移植。但 **UI 布局、对话交互、消息渲染、设置页、技能管理、上下文压缩、子代理、RAG、记忆** 等通用体验值得借鉴。

### 已确认的决策（用户确认）
1. **范围**：UI + 功能全量加强
2. **技术栈**：保持 Layui + jQuery + 原生 JS（不引入 Vue3/Element Plus）
3. **向导模式**：不恢复（保持单一「对话开发」模式）
4. **对话能力**：全部引入（上下文压缩、子代理、RAG、记忆、循环检测、缓存控制）
5. **子代理深度**：单层简化版（复用现有工具执行循环，结果以 system-reminder 注入主会话）
6. **RAG 实现**：embedding + 关键词降级（优先尝试 embedding 接口，模型不支持时自动降级关键词检索）
7. **压缩触发**：自动（token 阈值）+ 手动（前端进度环点击）双触发
8. **UI 改造范围**：会话列表卡片化+搜索、上下文进度环、消息区/输入区增强、工具管理 Tab（全做）

## 二、当前 CmsproAidev 已具备的能力

- SSE 流式对话（thinking/content/usage/error/tool_call/tool_result/summary/plan_update/file_changes 事件）
- 思考面板（TraeWork 式折叠时间线）
- 工具调用活动流（11+ 工具：file_read/write/delete/search、code_search、list_directory、parse_file、php_sandbox、run_command、http_request、db_query、todo_write、ask_user）
- 任务计划卡片（todo_write + plan_update）
- 完成报告卡片（文件清单 + 行数统计 + 撤销/保存/重做/diff）
- 多会话管理（新建/Fork/重命名/删除/导出/搜索）
- 模型管理（内置免费模型 + 自定义模型 + 渠道用量）
- 规则/技能管理（/ 命令下拉框注入）
- 文件树 + Ace 编辑器
- ask_user 交互卡片（单步 + 多步向导）
- 真停止、SSE keep-alive、工具取消、无感流式错误处理

## 三、宝塔 AI 值得借鉴的能力（映射到 CmsproAidev）

### 3.1 UI 布局与视觉（panel-view-ai.js）
| 宝塔能力 | CmsproAidev 落地 |
|---------|-----------------|
| 左侧助手/会话列表（可折叠） | 已有，增强：会话搜索、会话卡片化、每日额度/资源额度进度条（改为模型用量展示） |
| 顶部 chat-header（新建会话、助手名、上下文进度环） | 已有，增强：上下文使用率进度环 + 超阈值「点击压缩」 |
| 消息分块渲染（think/message/tool_call/subtask 分块） | 已有思考/工具分块，新增 subtask 子代理卡片 |
| 输入框 contenteditable + @提及 + 拖拽上传 + 工具栏 | 已有 @引用/图片/优化 prompt，增强：@site 改为 @应用、文件上传、智能模式开关 |
| 建议卡片（suggestion-card） | 新增：欢迎区建议卡片（仿站表单卡片 → 改为「快速开始」引导卡片） |
| 打字指示器（typing-dots） | 已有 loading-dots，增强为三点动画 |
| 上下文使用率 >99% 警告条 + 点击压缩 | 新增 |
| 模型卡片网格（设置页） | 已有模型管理，增强为卡片式 |
| 技能卡片网格 + 导入技能包 | 已有技能管理，增强为卡片式 + 导入技能包 |
| 骨架屏 | 新增：加载态骨架屏 |

### 3.2 对话引擎能力（mod/project/agent/）
| 宝塔能力 | CmsproAidev 落地 |
|---------|-----------------|
| 上下文压缩（ContextCompactor） | 新增：长对话自动压缩，保留最近 N 轮 + AI 生成摘要 |
| 子代理（Task 工具 + subtask 卡片） | 新增：复杂任务拆解为子代理，前端渲染 subtask 卡片 |
| RAG 检索（RAGService + SimpleVectorDB） | 新增：会话级向量检索，注入知识库上下文 |
| 会话记忆（MemoryManager） | 已有会话持久化，增强：token 统计、滑动窗口 |
| 循环异常检测（连续 3 轮一致则停止） | 新增 |
| 缓存控制（4 点缓存断点） | 新增：system/ENV/最后用户输入/最后 tool 消息 |
| 后台命令管理（CommandManager） | 新增：run_command 后台执行 + 状态推送 |
| 自动压缩（token 阈值触发） | 新增 |
| 意图分类 / 标题生成（SingleAgent） | 新增：自动生成会话标题 |
| 循环调用保护（SimpleAgent） | 新增 |

### 3.3 设置页（宝塔 /ai/setting）
| 宝塔能力 | CmsproAidev 落地 |
|---------|-----------------|
| AI模型 Tab（自定义 + 官方模型卡片网格） | 已有模型管理，增强为卡片式 + 启用/禁用开关 |
| 可用工具 Tab（按分类分组 + 开关） | 新增：工具启用/禁用管理 |
| AI助手设置 Tab（AI助手/AI提示开关） | 新增：对话行为开关 |

## 四、技术方案

### 4.1 架构分层
保持现有分层，新增服务类：

```
Services/
├── AidevService.php          # 现有：AI 调用核心（增强：缓存控制、循环检测）
├── ContextCompactorService.php # 新增：上下文压缩
├── SubAgentService.php       # 新增：子代理执行
├── RagService.php            # 新增：会话级向量检索
├── MemoryService.php         # 新增：会话记忆/token统计/标题生成
├── ToolService.php           # 现有：工具定义（增强：Task 子代理工具、后台命令）
├── ToolLogService.php        # 现有
├── FileChangeService.php     # 现有
└── DiffService.php           # 现有
```

### 4.2 数据层（新增表/字段）
| 变更 | 说明 |
|------|------|
| `app_cmspro_aidev_sessions` 新增 `summary` 字段 | 存储压缩后的会话摘要 |
| `app_cmspro_aidev_sessions` 新增 `token_count` 字段 | 会话累计 token |
| 新增 `app_cmspro_aidev_memories` 表 | 会话级记忆（向量化存储） |
| 新增 `app_cmspro_aidev_subtasks` 表 | 子代理任务记录 |
| 新增 `app_cmspro_aidev_tool_settings` 表 | 工具启用/禁用配置 |

### 4.3 上下文压缩（ContextCompactorService）
- 触发：消息总 token 超过阈值（默认 8000）时
- 流程：分割为轮次 → 保留最近 N 轮（默认 1）→ 其余交给 AI 生成摘要 → 输出 `[摘要消息] + [保留消息]`
- 摘要格式：`<analysis>`（思考）+ `<summary>`（结果），提取 `<summary>` 内容
- 前端：上下文使用率进度环 + 超阈值「点击压缩」按钮

### 4.4 子代理（SubAgentService + Task 工具）
- 新增 `Task` 工具：AI 可将复杂任务拆解为子代理执行
- 子代理继承父会话上下文，独立执行工具循环
- 前端渲染 subtask 卡片（含子工具调用）
- 子代理结果以 `<system-reminder>` 注入回主会话

### 4.5 RAG 检索（RagService）
- 会话级向量库：将用户-AI 对话对向量化存入 `app_cmspro_aidev_memories`
- 检索：cosine 相似度 + session_id 过滤 + 阈值筛选
- 注入：以 `<knowledge_base>` 标签包裹合并到用户输入
- 触发：SingleAgent 判断是否需要检索

### 4.6 记忆与标题生成（MemoryService）
- 会话 token 统计（启发式估算：汉字≈1.75、英文单词≈1.3、其他≈0.25）
- 自动生成会话标题（SingleAgent 调用）
- 滑动窗口记忆

### 4.7 循环检测与缓存控制（AidevService 增强）
- 循环异常检测：连续 3 轮 assistant 输出完全一致则强制停止
- 缓存控制：system 消息、ENV meta 消息、最后用户输入、最后 tool 消息 4 个固定断点

### 4.8 工具管理（ToolService 增强）
- 新增 `Task` 子代理工具
- 新增 `run_command` 后台执行模式（CommandManager）
- 工具启用/禁用（`app_cmspro_aidev_tool_settings`）

### 4.9 前端 UI（index.blade.php 增强）
- 左侧会话列表增强：搜索、卡片化、模型用量展示
- 顶部上下文进度环 + 压缩按钮
- 消息分块渲染增强：subtask 卡片
- 输入框增强：文件上传、智能模式开关
- 欢迎区建议卡片
- 骨架屏
- 设置页增强：工具管理 Tab

## 五、实施计划（分阶段）

### 阶段 1：对话引擎能力（后端）
1. ContextCompactorService（上下文压缩）
2. MemoryService（记忆/token统计/标题生成）
3. RagService（会话级向量检索）
4. SubAgentService + Task 工具（子代理）
5. AidevService 增强（循环检测、缓存控制）
6. ToolService 增强（后台命令、工具开关）
7. 数据层迁移（新表/字段）
8. 测试

### 阶段 2：前端 UI 增强
1. 会话列表增强（搜索/卡片化/用量）
2. 上下文进度环 + 压缩按钮
3. subtask 卡片渲染
4. 输入框增强（文件上传/智能模式）
5. 欢迎区建议卡片
6. 骨架屏
7. 设置页工具管理 Tab

### 阶段 3：文档与发布
1. 更新应用文档（doc/）
2. 版本升级（manifest.json 2.7.5 → 3.0.0）
3. 全量测试回归
4. 应用仓库提交

## 六、风险与注意事项
1. **技术栈差异**：保持 Layui+jQuery，宝塔的 Vue3 组件需用原生 JS 重写，工作量较大但可控
2. **RAG 向量化**：需引入 embedding 模型调用，依赖模型支持；不支持时降级为关键词检索
3. **子代理**：需控制递归深度，防止无限递归
4. **上下文压缩**：需保证摘要质量，避免丢失关键信息
5. **性能**：向量检索、子代理并发需控制资源消耗
6. **全局框架保护**：所有改动限于 `app/Apps/CmsproAidev/` 内，不修改框架代码
