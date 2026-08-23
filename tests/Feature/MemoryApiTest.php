<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 记忆库透明化管理 API 测试（v2.11.0）
 * 覆盖：记忆列表（会话标题关联/已删会话回退）、按会话过滤、
 *       手动添加（manual 类型，embedding 模型未配置时降级存储）、删除、参数验证
 */
class MemoryApiTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    private int $sessionId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->register(\App\Apps\CmsproAidev\ServiceProvider::class);
        $this->createTables();

        $this->admin = AdminUser::create([
            'username' => 'memory_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        $this->sessionId = (int) \DB::table('app_cmspro_aidev_sessions')->insertGetId([
            'project_id' => 1,
            'title' => '记忆测试会话',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function test_memory_list_joins_session_title(): void
    {
        \DB::table('app_cmspro_aidev_memories')->insert([
            'session_id' => $this->sessionId,
            'content_type' => 'qa',
            'content' => '项目使用 SQLite 数据库',
            'embedding' => null,
            'create_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/memories');

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('记忆测试会话', $response->json('data.0.session_title'));
        $this->assertSame('项目使用 SQLite 数据库', $response->json('data.0.content'));
        // 列表不得返回 embedding 向量（体积大且无展示价值）
        $this->assertArrayNotHasKey('embedding', $response->json('data.0'));
    }

    public function test_memory_list_falls_back_when_session_deleted(): void
    {
        $orphanId = (int) \DB::table('app_cmspro_aidev_memories')->insertGetId([
            'session_id' => 999999,
            'content_type' => 'summary',
            'content' => '孤儿记忆',
            'embedding' => null,
            'create_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/memories?session_id=999999');

        $response->assertOk()->assertJsonPath('code', 0);
        $this->assertSame('会话 #999999', $response->json('data.0.session_title'));
        $this->assertSame($orphanId, $response->json('data.0.id'));
    }

    public function test_memory_list_filters_by_session(): void
    {
        $otherSession = (int) \DB::table('app_cmspro_aidev_sessions')->insertGetId([
            'project_id' => 1,
            'title' => '另一会话',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
        \DB::table('app_cmspro_aidev_memories')->insert([
            ['session_id' => $this->sessionId, 'content_type' => 'qa', 'content' => '记忆A', 'embedding' => null, 'create_time' => now()],
            ['session_id' => $otherSession, 'content_type' => 'qa', 'content' => '记忆B', 'embedding' => null, 'create_time' => now()],
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/memories?session_id=' . $otherSession);

        $response->assertOk()->assertJsonPath('code', 0);
        $items = $response->json('data');
        $this->assertCount(1, $items);
        $this->assertSame('记忆B', $items[0]['content']);
    }

    public function test_memory_manual_add_and_delete(): void
    {
        // 手动添加（无 embedding 模型配置时降级为纯文本存储）
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories', [
                'session_id' => $this->sessionId,
                'content' => '登录接口位于 AuthController@login',
            ])->assertOk()->assertJsonPath('code', 0);

        $list = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/memories?session_id=' . $this->sessionId);
        $this->assertSame('manual', $list->json('data.0.content_type'));
        $this->assertSame('登录接口位于 AuthController@login', $list->json('data.0.content'));
        $memoryId = (int) $list->json('data.0.id');

        // 删除
        $this->actingAs($this->admin, 'admin')
            ->deleteJson('/api/admin/cmspro/aidev/memories/' . $memoryId)
            ->assertOk()->assertJsonPath('code', 0);

        $after = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/memories?session_id=' . $this->sessionId);
        $this->assertCount(0, $after->json('data'));
    }

    public function test_memory_delete_not_found(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->deleteJson('/api/admin/cmspro/aidev/memories/999999')
            ->assertOk()->assertJsonPath('code', 404);
    }

    public function test_memory_batch_delete(): void
    {
        \DB::table('app_cmspro_aidev_memories')->insert([
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '批量条目A', 'embedding' => null, 'create_time' => now()],
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '批量条目B', 'embedding' => null, 'create_time' => now()],
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '保留条目C', 'embedding' => null, 'create_time' => now()],
        ]);

        $ids = \DB::table('app_cmspro_aidev_memories')
            ->where('session_id', $this->sessionId)
            ->whereIn('content', ['批量条目A', '批量条目B'])
            ->pluck('id')->all();

        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories/batch-delete', ['ids' => $ids])
            ->assertOk()->assertJsonPath('code', 0)
            ->assertJsonPath('data.deleted', 2);

        $remaining = \DB::table('app_cmspro_aidev_memories')
            ->where('session_id', $this->sessionId)->pluck('content')->all();
        $this->assertSame(['保留条目C'], $remaining);
    }

    public function test_memory_batch_delete_validates_ids(): void
    {
        // ids 必填
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories/batch-delete', [])
            ->assertStatus(422);

        // ids 不能为空数组
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories/batch-delete', ['ids' => []])
            ->assertStatus(422);
    }

    public function test_memory_clear_by_session(): void
    {
        $otherSession = (int) \DB::table('app_cmspro_aidev_sessions')->insertGetId([
            'project_id' => 1, 'title' => '其他会话', 'status' => 1, 'create_time' => now(), 'update_time' => now(),
        ]);
        \DB::table('app_cmspro_aidev_memories')->insert([
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '本会话记忆', 'embedding' => null, 'create_time' => now()],
            ['session_id' => $otherSession, 'content_type' => 'fact', 'content' => '其他会话记忆', 'embedding' => null, 'create_time' => now()],
        ]);

        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories/clear', ['session_id' => $this->sessionId])
            ->assertOk()->assertJsonPath('code', 0)
            ->assertJsonPath('data.deleted', 1);

        // 仅清空目标会话，其他会话不受影响
        $this->assertSame(0, \DB::table('app_cmspro_aidev_memories')->where('session_id', $this->sessionId)->count());
        $this->assertSame(1, \DB::table('app_cmspro_aidev_memories')->where('session_id', $otherSession)->count());
    }

    public function test_memory_clear_all(): void
    {
        \DB::table('app_cmspro_aidev_memories')->insert([
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '记忆1', 'embedding' => null, 'create_time' => now()],
            ['session_id' => $this->sessionId, 'content_type' => 'fact', 'content' => '记忆2', 'embedding' => null, 'create_time' => now()],
        ]);

        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories/clear')
            ->assertOk()->assertJsonPath('code', 0)
            ->assertJsonPath('data.deleted', 2)
            ->assertJsonPath('data.scope', '全部会话');

        $this->assertSame(0, \DB::table('app_cmspro_aidev_memories')->count());
    }

    public function test_memory_validates_params(): void
    {
        // session_id 必须存在于会话表
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories', [
                'session_id' => 999999,
                'content' => '无效会话',
            ])->assertStatus(422);

        // content 必填
        $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/cmspro/aidev/memories', [
                'session_id' => $this->sessionId,
                'content' => '',
            ])->assertStatus(422);
    }

    protected function createTables(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_sessions')) {
            Schema::create('app_cmspro_aidev_sessions', function ($table) {
                $table->increments('id');
                $table->unsignedBigInteger('project_id')->default(0);
                $table->string('title', 200)->default('新会话');
                $table->unsignedBigInteger('parent_id')->default(0);
                $table->unsignedBigInteger('model_id')->default(0);
                $table->unsignedBigInteger('agent_id')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_cmspro_aidev_memories')) {
            Schema::create('app_cmspro_aidev_memories', function ($table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('session_id');
                $table->string('content_type', 20)->default('qa');
                $table->text('content');
                $table->json('embedding')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->index('session_id');
            });
        }

        if (!Schema::hasTable('app_cmspro_aidev_models')) {
            // RagService embedding 解析依赖模型表；空表使其返回 null 走降级存储
            Schema::create('app_cmspro_aidev_models', function ($table) {
                $table->increments('id');
                $table->string('name', 100)->default('');
                $table->string('api_base', 255)->default('');
                $table->text('api_key')->nullable();
                $table->unsignedTinyInteger('is_default')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}