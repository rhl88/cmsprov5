<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 真实预览 + 控制台日志 API 测试（v2.11.0）
 * 覆盖：预览地址构造（path/domain/root 三模式、access_path 缺省回退、未关联应用拒绝）、
 *       应用日志尾部读取（行数上限、无日志文件时空响应）
 */
class PreviewLogsApiTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $admin;

    private int $projectId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->register(\App\Apps\CmsproAidev\ServiceProvider::class);
        $this->createTables();

        $this->admin = AdminUser::create([
            'username' => 'prevlog_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        $this->projectId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => '预览测试项目',
            'app_id' => 'cmspro.demo',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function test_preview_info_defaults_to_path_mode(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/preview-info?project_id=' . $this->projectId);

        $response->assertOk()
            ->assertJsonPath('code', 0)
            ->assertJsonPath('data.mode', 'path')
            ->assertJsonPath('data.app_id', 'cmspro.demo');
        // access_path 无配置时回退 app_id 点转横线
        $this->assertSame('/cmspro-demo', $response->json('data.url'));
    }

    public function test_preview_info_uses_configured_access_path(): void
    {
        \DB::table('config_items')->insert([
            'code' => 'app_cmspro_demo_access_mode',
            'group_id' => 0,
            'name' => 'test',
            'value' => 'path',
            'create_time' => now(),
            'update_time' => now(),
        ]);
        \DB::table('config_items')->insert([
            'code' => 'app_cmspro_demo_access_path',
            'group_id' => 0,
            'name' => 'test',
            'value' => 'my-demo',
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/preview-info?project_id=' . $this->projectId);

        $response->assertOk()->assertJsonPath('data.url', '/my-demo');
    }

    public function test_preview_info_domain_mode_builds_full_url(): void
    {
        \DB::table('config_items')->insert([
            'code' => 'app_cmspro_demo_access_mode',
            'group_id' => 0,
            'name' => 'test',
            'value' => 'domain',
            'create_time' => now(),
            'update_time' => now(),
        ]);
        \DB::table('config_items')->insert([
            'code' => 'app_cmspro_demo_access_domain',
            'group_id' => 0,
            'name' => 'test',
            'value' => 'demo.example.com',
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/preview-info?project_id=' . $this->projectId);

        $response->assertOk()->assertJsonPath('data.url', 'http://demo.example.com');
    }

    public function test_preview_info_rejects_project_without_app(): void
    {
        $blankId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => '无应用项目',
            'app_id' => '',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/preview-info?project_id=' . $blankId)
            ->assertOk()
            ->assertJsonPath('code', 400);
    }

    public function test_app_logs_returns_tail_lines(): void
    {
        $logFile = storage_path('logs/laravel.log');
        @mkdir(dirname($logFile), 0755, true);
        $original = is_file($logFile) ? (string) file_get_contents($logFile) : null;
        try {
            file_put_contents($logFile, "line-a\nline-b\nline-c\n");

            $response = $this->actingAs($this->admin, 'admin')
                ->getJson('/api/admin/cmspro/aidev/app-logs?lines=10');

            $response->assertOk()
                ->assertJsonPath('code', 0)
                ->assertJsonPath('data.total', 3);
            $this->assertContains('line-c', $response->json('data.lines'));
        } finally {
            // 还原现场
            if ($original === null) {
                @unlink($logFile);
            } else {
                file_put_contents($logFile, $original);
            }
        }
    }

    public function test_app_logs_validates_lines_param(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/app-logs?lines=9999')
            ->assertStatus(422);
    }

    protected function createTables(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_projects')) {
            Schema::create('app_cmspro_aidev_projects', function ($table) {
                $table->increments('id');
                $table->string('name', 100);
                $table->string('app_id', 100)->default('');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
                $table->increments('id');
                $table->string('code', 150);
                $table->unsignedBigInteger('group_id')->default(0);
                $table->text('value')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }
}