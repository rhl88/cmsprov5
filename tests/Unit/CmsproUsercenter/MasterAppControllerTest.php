<?php

namespace Tests\Unit\CmsproUsercenter;

use App\Apps\CmsproUsercenter\Controllers\Admin\MasterAppController;
use App\Apps\CmsproUsercenter\Models\MasterApp;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Route;

class MasterAppControllerTest extends UsercenterTestCase
{
    private AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // 测试环境使用内存 SQLite，AppServiceProvider 不会自动注册应用路由，
        // 需要手动注册被测路由
        Route::prefix('admin/cmspro/usercenter')
            ->middleware(['web', 'auth:admin'])
            ->group(function () {
                Route::get('/api/apps', [MasterAppController::class, 'list']);
                Route::post('/api/apps', [MasterAppController::class, 'store']);
                Route::delete('/api/apps/{id}', [MasterAppController::class, 'destroy']);
                Route::post('/api/apps/{id}/reset-secret', [MasterAppController::class, 'resetSecret']);
            });

        $this->admin = $this->createAdmin();
    }

    /**
     * 测试从站列表接口
     */
    public function test_list_apps(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/admin/cmspro/usercenter/api/apps');

        $response->assertStatus(200);
        $response->assertJsonStructure(['code', 'count', 'data']);
    }

    /**
     * 测试新增从站
     */
    public function test_create_app(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/admin/cmspro/usercenter/api/apps', [
                'app_name' => '测试从站' . uniqid(),
                'site_url' => 'https://test' . uniqid() . '.com',
                'callback_url' => 'https://test' . uniqid() . '.com/usercenter/callback',
                'sync_callback_url' => 'https://test' . uniqid() . '.com/usercenter/sync',
            ]);

        $response->assertStatus(200);
        $response->assertJson(['code' => 0]);
        $response->assertJsonStructure(['data' => ['app_id', 'app_secret']]);
    }

    /**
     * 测试新增从站 - 缺少必填字段
     */
    public function test_create_app_validation_fails(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/admin/cmspro/usercenter/api/apps', []);

        $response->assertStatus(422);
    }

    /**
     * 测试重置密钥
     */
    public function test_reset_secret(): void
    {
        $result = $this->createMasterApp(['app_name' => '重置密钥测试']);
        $app = $result['app'];

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson("/admin/cmspro/usercenter/api/apps/{$app->id}/reset-secret");

        $response->assertStatus(200);
        $response->assertJson(['code' => 0]);
        $response->assertJsonStructure(['data' => ['app_secret']]);
    }

    /**
     * 测试删除从站
     */
    public function test_delete_app(): void
    {
        $result = $this->createMasterApp(['app_name' => '删除测试']);
        $app = $result['app'];

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/admin/cmspro/usercenter/api/apps/{$app->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('app_cmspro_usercenter_master_apps', ['id' => $app->id]);
    }
}
