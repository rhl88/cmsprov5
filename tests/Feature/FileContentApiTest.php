<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 文件二进制读取接口测试（文件树双击预览图片/音视频）
 * 覆盖：文本文件读取、图片二进制 + MIME、路径穿越拦截、文件不存在、参数校验
 * 使用真实存在的 CmsproDemo 应用目录（icon.png / manifest.json）作为读取目标
 */
class FileContentApiTest extends TestCase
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
            'username' => 'fcont_' . uniqid(),
            'password' => bcrypt('123456'),
            'status' => 1,
        ]);

        $this->projectId = (int) \DB::table('app_cmspro_aidev_projects')->insertGetId([
            'name' => '文件预览测试项目',
            'app_id' => 'cmspro.demo',
            'status' => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function test_read_text_file_returns_content(): void
    {
        $expected = file_get_contents(base_path('app/Apps/CmsproDemo/manifest.json'));

        $response = $this->actingAs($this->admin, 'admin')
            ->get('/api/admin/cmspro/aidev/file-content?' . http_build_query([
                'project_id' => $this->projectId,
                'path' => 'manifest.json',
            ]));

        $response->assertOk();
        $this->assertSame($expected, $response->getContent(), '文本文件内容应与磁盘一致');
    }

    public function test_read_image_returns_binary_with_mime(): void
    {
        $expected = file_get_contents(base_path('app/Apps/CmsproDemo/icon.png'));

        $response = $this->actingAs($this->admin, 'admin')
            ->get('/api/admin/cmspro/aidev/file-content?' . http_build_query([
                'project_id' => $this->projectId,
                'path' => 'icon.png',
            ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'image/png');
        $this->assertSame($expected, $response->getContent(), '图片二进制内容应与磁盘一致');
    }

    public function test_rejects_path_traversal(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/file-content?' . http_build_query([
                'project_id' => $this->projectId,
                'path' => '../README.md',
            ]))
            ->assertStatus(200)
            ->assertJsonPath('code', 400)
            ->assertJsonPath('message', '非法文件路径');
    }

    public function test_rejects_missing_file(): void
    {
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/file-content?' . http_build_query([
                'project_id' => $this->projectId,
                'path' => 'not_exist.txt',
            ]))
            ->assertStatus(200)
            ->assertJsonPath('code', 400)
            ->assertJsonPath('message', '文件不存在');
    }

    public function test_requires_valid_params(): void
    {
        // 缺少 path
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/file-content?project_id=' . $this->projectId)
            ->assertStatus(422);

        // project_id 不存在
        $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/cmspro/aidev/file-content?' . http_build_query([
                'project_id' => 999999,
                'path' => 'manifest.json',
            ]))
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
    }
}
