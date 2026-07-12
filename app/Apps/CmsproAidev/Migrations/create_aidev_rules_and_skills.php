<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 规则表
        if (!Schema::hasTable('app_cmspro_aidev_rules')) {
            Schema::create('app_cmspro_aidev_rules', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('name', 100)->comment('规则名称');
                $table->string('source', 100)->nullable()->comment('来源（文件名或自定义）');
                $table->text('content')->comment('规则内容');
                $table->unsignedInteger('priority')->default(0)->comment('优先级（越大越靠前）');
                $table->unsignedTinyInteger('enabled')->default(1)->comment('是否启用：0-禁用 1-启用');
                $table->unsignedTinyInteger('is_builtin')->default(0)->comment('是否内置：0-自定义 1-内置（不可删除）');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');
            });
            DB::statement("ALTER TABLE `app_cmspro_aidev_rules` COMMENT 'AI助手行为规则表'");
        }

        // 技能表
        if (!Schema::hasTable('app_cmspro_aidev_skills')) {
            Schema::create('app_cmspro_aidev_skills', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('name', 100)->comment('技能名称');
                $table->string('trigger_condition', 200)->nullable()->comment('触发条件描述');
                $table->text('description')->nullable()->comment('技能描述');
                $table->text('content')->comment('技能内容（提示词）');
                $table->unsignedInteger('priority')->default(0)->comment('优先级');
                $table->unsignedTinyInteger('enabled')->default(1)->comment('是否启用：0-禁用 1-启用');
                $table->unsignedTinyInteger('is_builtin')->default(0)->comment('是否内置：0-自定义 1-内置（不可删除）');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');
            });
            DB::statement("ALTER TABLE `app_cmspro_aidev_skills` COMMENT 'AI助手技能表'");
        }

        // 插入内置规则
        $this->seedBuiltinRules();

        // 插入内置技能
        $this->seedBuiltinSkills();
    }

    private function seedBuiltinRules(): void
    {
        $now = date('Y-m-d H:i:s');
        $rulesDir = __DIR__ . '/../Rules';

        // 内置规则定义（source 字段唯一标识）
        $builtinRules = [
            [
                'source' => 'CLAUDE.md',
                'name' => 'CLAUDE.md - 编码行为准则',
                'priority' => 10,
            ],
            [
                'source' => 'superpowers-zh.md',
                'name' => 'Superpowers-ZH - 技能框架',
                'priority' => 10,
            ],
        ];

        foreach ($builtinRules as $rule) {
            // 已存在则跳过
            if (DB::table('app_cmspro_aidev_rules')->where('source', $rule['source'])->exists()) {
                continue;
            }

            $filePath = $rulesDir . '/' . $rule['source'];
            $content = file_exists($filePath) ? file_get_contents($filePath) : '';

            DB::table('app_cmspro_aidev_rules')->insert([
                'name' => $rule['name'],
                'source' => $rule['source'],
                'content' => $content,
                'priority' => $rule['priority'],
                'enabled' => 1,
                'is_builtin' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
    }

    private function seedBuiltinSkills(): void
    {
        $now = date('Y-m-d H:i:s');
        $skillsDir = __DIR__ . '/../Skills';

        $skills = [
            ['name' => 'using-superpowers', 'trigger_condition' => '在开始任何对话时——确立如何查找和使用技能', 'description' => '超级技能框架的使用入口——要求在任何响应之前先调用 Skill 工具检查匹配的技能', 'priority' => 1],
            ['name' => 'systematic-debugging', 'trigger_condition' => '遇到任何 Bug、测试失败或异常行为时，在提出修复方案之前', 'description' => '系统化调试流程：根因调查→模式分析→假设验证→实施修复，3次以上失败需质疑架构', 'priority' => 2],
            ['name' => 'verification-before-completion', 'trigger_condition' => '在宣称工作完成、已修复或测试通过之前，在提交或创建 PR 之前', 'description' => '完成前验证铁律——必须运行验证命令并确认输出后才能声称成功', 'priority' => 3],
            ['name' => 'brainstorming', 'trigger_condition' => '在任何创造性工作之前——创建功能、构建组件、添加功能或修改行为时', 'description' => '在实现之前通过协作对话探索用户意图、需求和设计，必须先获得用户批准设计方案', 'priority' => 4],
            ['name' => 'writing-plans', 'trigger_condition' => '当你有规格说明或需求用于多步骤任务时，在动手写代码之前', 'description' => '编写详细实现计划——将设计转化为小步骤任务，每个任务含精确文件路径、完整代码、验证命令', 'priority' => 5],
            ['name' => 'executing-plans', 'trigger_condition' => '当你有一份书面实现计划需要在单独的会话中执行，并设有审查检查点时', 'description' => '按计划逐任务执行——先批判性审查，再逐一实现验证提交', 'priority' => 6],
            ['name' => 'subagent-driven-development', 'trigger_condition' => '当在当前会话中执行包含独立任务的实现计划时', 'description' => '子智能体驱动开发——每个任务分派全新子智能体实现，完成后进行规格+代码两阶段审查', 'priority' => 7],
            ['name' => 'dispatching-parallel-agents', 'trigger_condition' => '当面对 2 个以上可以独立进行、无共享状态或顺序依赖的任务时', 'description' => '并行分派子智能体处理多个独立问题域——每个独立问题分派专用智能体并发处理', 'priority' => 8],
            ['name' => 'test-driven-development', 'trigger_condition' => '在实现任何功能或修复 Bug 时，在编写实现代码之前', 'description' => 'TDD 红-绿-重构循环——先写失败测试→写最少代码通过→重构清理', 'priority' => 9],
            ['name' => 'karpathy-guidelines', 'trigger_condition' => '编写或编辑代码时——减少过度工程、不必要变更和隐藏假设', 'description' => '编码四原则：编码前思考、简单优先、外科手术式修改、目标驱动执行', 'priority' => 10],
            ['name' => 'dev-standards', 'trigger_condition' => '编写任何代码时——作为通用开发规范必须遵循', 'description' => '通用开发规范：命名、格式、结构、架构、安全、性能等核心原则', 'priority' => 11],
            ['name' => 'frontend-dev', 'trigger_condition' => '开发前端页面、组件、API调用、路由、权限、表单、样式时', 'description' => 'Vue3 + Arco Design Pro 前端开发规范——涵盖技术栈、目录结构、API路径规范等', 'priority' => 12],
            ['name' => 'database-change-management', 'trigger_condition' => '进行涉及数据库结构或数据变更的程序修改时', 'description' => '数据库变更管理规范——完整SQL升级脚本、版本控制、回滚方案、幂等性处理', 'priority' => 13],
            ['name' => 'chinese-code-review', 'trigger_condition' => '代码审查且团队使用中文沟通时', 'description' => '中文代码审查规范——分级标注体系（必须修复/建议修改/仅供参考/问题）', 'priority' => 14],
            ['name' => 'chinese-commit-conventions', 'trigger_condition' => '编写 Git commit message 且项目使用中文时', 'description' => '中文 Git 提交规范——Conventional Commits 中文适配版，含类型对照表和 changelog 方案', 'priority' => 15],
            ['name' => 'chinese-documentation', 'trigger_condition' => '编写中文技术文档、API 文档、README 时', 'description' => '中文技术文档写作规范——排版、术语、结构一步到位，告别机翻味', 'priority' => 16],
            ['name' => 'chinese-git-workflow', 'trigger_condition' => '项目使用 Gitee / Coding / 极狐 GitLab 等国内 Git 平台时', 'description' => '适配国内 Git 平台和团队习惯的工作流规范——分支模型、命名规范、CI/CD 适配', 'priority' => 17],
            ['name' => 'requesting-code-review', 'trigger_condition' => '完成任务、实现重要功能或合并前，用于验证工作成果', 'description' => '请求代码审查的规范流程——分派子代理审查，Critical/Important/Minor 分级处理', 'priority' => 18],
            ['name' => 'receiving-code-review', 'trigger_condition' => '收到代码审查反馈后、实施建议之前——尤其当反馈不明确时', 'description' => '接收代码审查反馈的规范——先验证再实施，禁止敷衍附和，技术严谨性优先', 'priority' => 19],
            ['name' => 'using-git-worktrees', 'trigger_condition' => '当需要开始与当前工作区隔离的功能开发或执行实现计划之前', 'description' => '使用 Git 工作树创建隔离工作区——智能目录选择、安全验证、自动环境设置', 'priority' => 20],
            ['name' => 'finishing-a-development-branch', 'trigger_condition' => '当实现完成、所有测试通过、需要决定如何集成工作时', 'description' => '引导开发工作收尾——提供合并/PR/清理等结构化选项', 'priority' => 21],
            ['name' => 'code-archive', 'trigger_condition' => '完成代码修改后，收集系统核心变更文件并生成升级包时', 'description' => '代码调整存档与升级包生成——生成upgrade.json清单，打包为cmspro格式升级包', 'priority' => 22],
            ['name' => 'cmspro-release', 'trigger_condition' => '用户要求发布 CmsPro 系统版本、制作安装程序、打包发布版本时', 'description' => '生成 CmsPro v5 系统安装包——四步 Web 安装引导，输出精简 ZIP 包', 'priority' => 23],
            ['name' => 'mcp-builder', 'trigger_condition' => '构建 MCP 服务器或工具时——让 AI 助手连接外部能力', 'description' => 'MCP 服务器构建方法论——系统化设计、实现、测试和部署 Model Context Protocol 服务器', 'priority' => 24],
            ['name' => 'workflow-runner', 'trigger_condition' => '用户提供 .yaml 工作流文件或要求多角色协作完成任务时', 'description' => '多角色编排工作流执行器——解析 YAML 定义，按 DAG 拓扑顺序逐层执行', 'priority' => 25],
            ['name' => 'writing-skills', 'trigger_condition' => '当创建新技能、编辑现有技能或在部署前验证技能是否有效时', 'description' => '技能编写方法论——将 TDD 应用于流程文档：基线→针对违规→堵住合理化借口', 'priority' => 26],
        ];

        foreach ($skills as $skill) {
            // 已存在则跳过
            if (DB::table('app_cmspro_aidev_skills')->where('name', $skill['name'])->exists()) {
                continue;
            }

            $filePath = $skillsDir . '/' . $skill['name'] . '/SKILL.md';
            if (!file_exists($filePath)) {
                continue;
            }

            $content = file_get_contents($filePath);
            if (empty($content)) {
                continue;
            }

            DB::table('app_cmspro_aidev_skills')->insert([
                'name' => $skill['name'],
                'trigger_condition' => $skill['trigger_condition'],
                'description' => $skill['description'],
                'content' => $content,
                'priority' => $skill['priority'],
                'enabled' => 1,
                'is_builtin' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_aidev_skills');
        Schema::dropIfExists('app_cmspro_aidev_rules');
    }
};
