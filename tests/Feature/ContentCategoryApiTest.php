<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use Database\Seeders\AdminMenuSeeder;
use Database\Seeders\AdminPermissionSeeder;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentCategoryApiTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRoleSeeder::class);
        $this->seed(AdminPermissionSeeder::class);
        $this->seed(AdminMenuSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->admin = AdminUser::first();
    }

    public function test_unauthenticated_request_redirects(): void
    {
        $response = $this->getJson('/api/admin/content-categories');

        $response->assertStatus(401);
    }

    public function test_can_get_category_tree(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/content-categories');

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);
    }

    public function test_can_create_category(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-categories', [
                'name' => '测试分类',
                'parent_id' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_categories', [
            'name' => '测试分类',
            'parent_id' => 0,
        ]);
    }

    public function test_can_update_category(): void
    {
        $category = ContentCategory::create([
            'parent_id' => 0,
            'name' => '原始分类',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/content-categories/{$category->id}", [
                'name' => '更新分类',
                'parent_id' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_categories', [
            'id' => $category->id,
            'name' => '更新分类',
        ]);
    }

    public function test_can_delete_category(): void
    {
        $category = ContentCategory::create([
            'parent_id' => 0,
            'name' => '待删除分类',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('content_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_category_with_model_cannot_add_child(): void
    {
        $model = ContentModel::create([
            'name' => '测试模型',
            'alias' => 'test_model',
            'table_name' => 'content_test_model',
            'sort' => 0,
            'status' => 1,
        ]);

        $parent = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $model->id,
            'name' => '已绑定模型分类',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-categories', [
                'name' => '子分类',
                'parent_id' => $parent->id,
                'status' => 1,
            ]);

        $response->assertStatus(422);
    }
}
