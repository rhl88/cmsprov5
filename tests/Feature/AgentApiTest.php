<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 智能体管理 API 测试（v2.11.0 场景化智能体）
 * 覆盖：内置种子列表、自定义智能体 CRUD、启停、内置保护、
 *       删除解绑会话、会话 store/update 携带 agent_id
 */
class AgentApiTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    private int $projectId;

    protected function setUp(): void
    {
        parent::setUp();
        // 内存库中 apps 表为空，应用路由不会被自动注册，这里手动注册以启用待测路由
        $this->app->register(\App\Apps\CmsproAidev\ServiceProvider::class);
        $this->createTables();
        $this->seedBuiltinAgents();

        $this->admin = AdminUser::create([
            'username' => 'agent_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        $this->projectId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => '智能体测试项目',
            'app_id' => '',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function test_agent_list_returns_builtin_seeds_sorted(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/agents');

        $response->assertOk()
            ->assertJsonPath('code', 0);

        $agents = $response->json('data');
        $this->assertGreaterThanOrEqual(3, count($agents), '内置种子智能体应存在');

        // 按 sort 升序：应用开发(1) -> Code Review(2) -> Bug 排查(3)
        $this->assertSame('应用开发', $agents[0]['name']);
        $this->assertSame('Code Review', $agents[1]['name']);
        $this->assertSame('Bug 排查', $agents[2]['name']);

        // Code Review 专入口：只读工具集（不含写文件工具）
        $codeReview = $agents[1];
        $this->assertContains('file_read', $codeReview['tools_json']);
        $this->assertNotContains('file_write', $codeReview['tools_json']);
        $this->assertNotContains('edit_file', $codeReview['tools_json']);
    }

    public function test_agent_save_creates_custom_agent_with_generated_code(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/agents', [
                'name' => '单元测试专家',
                'icon' => 'fa-flask',
                'description' => '专注编写 Laravel 测试用例',
                'system_prompt_addition' => '## 角色：测试专家' . "\n" . '优先使用 PHPUnit 编写测试。',
                'tools_json' => ['file_read', 'file_write', 'run_command'],
                'sort' => 50,
            ]);

        $response->assertOk()->assertJsonPath('code', 0);
        $agentId = $response->json('data.id');

        $this->assertDatabaseHas('app_cmspro_aidev_agents', [
            'id' => $agentId,
            'name' => '单元测试专家',
            'is_builtin' => 0,
            'enabled' => 1,
        ]);
        // code 自动生成，避免与内置冲突
        $code = \DB::table('app_cmspro_aidev_agents')->where('id', $agentId)->value('code');
        $this->assertStringStartsWith('custom_', $code);
    }

    public function test_agent_update_supports_partial_fields_and_tools_reset(): void
    {
        $agentId = $this->createCustomAgent(['file_read', 'code_search']);

        // 局部更新：仅改名称与工具集（传 null 恢复全量）
        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/cmspro/aidev/agents/{$agentId}", [
                'name' => '重命名智能体',
                'tools_json' => null,
            ]);

        $response->assertOk()->assertJsonPath('code', 0);

        $agent = \DB::table('app_cmspro_aidev_agents')->where('id', $agentId)->first();
        $this->assertSame('重命名智能体', $agent->name);
        // 提示词增量未被局部更新覆盖
        $this->assertSame('原始提示词', $agent->system_prompt_addition);
        // tools_json=null 表示全量工具（数据库存 NULL）
        $this->assertNull($agent->tools_json);
    }

    public function test_agent_toggle_switches_enabled(): void
    {
        $agentId = $this->createCustomAgent();

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson("/api/admin/cmspro/aidev/agents/{$agentId}/toggle");

        $response->assertOk();
        $this->assertDatabaseHas('app_cmspro_aidev_agents', [
            'id' => $agentId,
            'enabled' => 0,
        ]);
    }

    public function test_agent_delete_rejects_builtin(): void
    {
        $builtinId = (int) \DB::table('app_cmspro_aidev_agents')
            ->where('code', 'code_review')->value('id');

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/cmspro/aidev/agents/{$builtinId}");

        $response->assertOk()->assertJsonPath('code', 400);
        $this->assertDatabaseHas('app_cmspro_aidev_agents', ['id' => $builtinId]);
    }

    public function test_agent_delete_unbinds_sessions(): void
    {
        $agentId = $this->createCustomAgent();

        // 会话绑定该智能体
        $sessionId = (int) \DB::table('app_cmspro_aidev_sessions')->insertGetId([
            'project_id' => $this->projectId,
            'title' => '绑定智能体会话',
            'model_id' => null,
            'agent_id' => $agentId,
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/cmspro/aidev/agents/{$agentId}");

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertDatabaseMissing('app_cmspro_aidev_agents', ['id' => $agentId]);
        // 引用会话解绑回退默认助手
        $this->assertDatabaseHas('app_cmspro_aidev_sessions', [
            'id' => $sessionId,
            'agent_id' => null,
        ]);
    }

    public function test_session_store_and_update_carry_agent_id(): void
    {
        $agentId = $this->createCustomAgent();

        // 创建会话携带 agent_id
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/sessions', [
                'project_id' => $this->projectId,
                'title' => '智能体会话',
                'agent_id' => $agentId,
            ]);
        $response->assertOk();
        $sessionId = $response->json('data.id');
        $this->assertDatabaseHas('app_cmspro_aidev_sessions', [
            'id' => $sessionId,
            'agent_id' => $agentId,
        ]);

        // 更新会话切换智能体
        $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/cmspro/aidev/sessions/{$sessionId}", [
                'agent_id' => null,
            ])
            ->assertOk();
        $this->assertDatabaseHas('app_cmspro_aidev_sessions', [
            'id' => $sessionId,
            'agent_id' => null,
        ]);
    }

    public function test_session_list_includes_agent_id(): void
    {
        $agentId = $this->createCustomAgent();
        \DB::table('app_cmspro_aidev_sessions')->insert([
            'project_id' => $this->projectId,
            'title' => '带智能体会话',
            'model_id' => null,
            'agent_id' => $agentId,
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/sessions?project_id=' . $this->projectId);

        $response->assertOk();
        $sessions = $response->json('data');
        $this->assertNotEmpty($sessions);
        $this->assertSame($agentId, $sessions[0]['agent_id']);
    }

    // =========== 辅助方法 ===========

    private function createCustomAgent(array $tools = ['file_read']): int
    {
        return (int) \DB::table('app_cmspro_aidev_agents')->insertGetId([
            'name' => '自定义智能体',
            'code' => 'custom_' . uniqid(),
            'icon' => 'fa-flask',
            'description' => '测试用自定义智能体',
            'system_prompt_addition' => '原始提示词',
            'tools_json' => json_encode($tools),
            'model_id' => null,
            'sort' => 100,
            'enabled' => 1,
            'is_builtin' => 0,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    private function seedBuiltinAgents(): void
    {
        $now = date('Y-m-d H:i:s');
        $seeds = [
            ['code' => 'app_builder', 'name' => '应用开发', 'icon' => 'fa-rocket', 'sort' => 1, 'tools_json' => null],
            ['code' => 'code_review', 'name' => 'Code Review', 'icon' => 'fa-eye', 'sort' => 2,
                'tools_json' => json_encode(['file_read', 'file_search', 'code_search', 'list_directory', 'parse_file', 'get_diagnostics', 'run_command', 'todo_write', 'ask_user'])],
            ['code' => 'bug_fixer', 'name' => 'Bug 排查', 'icon' => 'fa-bug', 'sort' => 3, 'tools_json' => null],
        ];
        foreach ($seeds as $seed) {
            \DB::table('app_cmspro_aidev_agents')->insert([
                'name' => $seed['name'],
                'code' => $seed['code'],
                'icon' => $seed['icon'],
                'description' => $seed['name'] . '内置智能体',
                'system_prompt_addition' => '## 当前智能体角色：' . $seed['name'],
                'tools_json' => $seed['tools_json'],
                'model_id' => null,
                'sort' => $seed['sort'],
                'enabled' => 1,
                'is_builtin' => 1,
                'create_time' => $now,
                'update_time' => $now,
            ]);
        }
    }

    protected function createTables(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_projects')) {
            Schema::create('app_cmspro_aidev_projects', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 100);
                $table->string('app_id', 100)->default('');
                $table->string('description', 500)->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
        if (!Schema::hasTable('app_cmspro_aidev_sessions')) {
            Schema::create('app_cmspro_aidev_sessions', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('project_id');
                $table->string('title', 200)->nullable();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->unsignedBigInteger('agent_id')->nullable();
                $table->text('summary')->nullable();
                $table->unsignedBigInteger('tokens_used')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
        if (!Schema::hasTable('app_cmspro_aidev_conversations')) {
            Schema::create('app_cmspro_aidev_conversations', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('project_id')->index();
                $table->unsignedBigInteger('session_id')->nullable();
                $table->string('role', 20);
                $table->text('content')->nullable();
                $table->json('input_images')->nullable();
                $table->json('attachments')->nullable();
                $table->string('model', 100)->nullable();
                $table->text('thinking_content')->nullable();
                $table->json('generated_files')->nullable();
                $table->json('plan')->nullable();
                $table->unsignedBigInteger('tokens_used')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
        if (!Schema::hasTable('app_cmspro_aidev_agents')) {
            Schema::create('app_cmspro_aidev_agents', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 100);
                $table->string('code', 100);
                $table->string('icon', 50)->default('fa-rocket');
                $table->string('description', 500)->nullable();
                $table->text('system_prompt_addition');
                $table->json('tools_json')->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('enabled')->default(1);
                $table->unsignedTinyInteger('is_builtin')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique('code');
            });
        }
    }
}