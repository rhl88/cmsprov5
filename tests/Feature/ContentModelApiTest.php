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
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentModelApiTest extends TestCase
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

    public function test_can_create_model_with_extension_table(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-models', [
                'name' => '产品',
                'alias' => 'product',
                'description' => '产品模型',
                'sort' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_models', [
            'name' => '产品',
            'alias' => 'product',
        ]);

        $this->assertTrue(Schema::hasTable('content_product'));
    }

    public function test_can_delete_model_with_extension_table(): void
    {
        $model = ContentModel::create([
            'name' => '临时模型',
            'alias' => 'temp_model',
            'table_name' => 'content_temp_model',
            'sort' => 0,
            'status' => 1,
        ]);

        Schema::create('content_temp_model', function ($table) {
            $table->bigIncrements('id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });

        $this->assertTrue(Schema::hasTable('content_temp_model'));

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-models/{$model->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('content_models', [
            'id' => $model->id,
        ]);

        $this->assertFalse(Schema::hasTable('content_temp_model'));
    }

    public function test_duplicate_alias_rejected(): void
    {
        ContentModel::create([
            'name' => '文章',
            'alias' => 'article',
            'table_name' => 'content_article',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-models', [
                'name' => '重复别名',
                'alias' => 'article',
                'sort' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(422);
    }

    public function test_model_with_categories_cannot_be_deleted(): void
    {
        $model = ContentModel::create([
            'name' => '有分类模型',
            'alias' => 'cat_model',
            'table_name' => 'content_cat_model',
            'sort' => 0,
            'status' => 1,
        ]);

        ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $model->id,
            'name' => '关联分类',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-models/{$model->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 40202]);

        $this->assertDatabaseHas('content_models', [
            'id' => $model->id,
        ]);
    }
}
