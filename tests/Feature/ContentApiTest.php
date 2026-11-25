<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use Database\Seeders\AdminMenuSeeder;
use Database\Seeders\AdminPermissionSeeder;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;

    protected ContentModel $model;

    protected ContentCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRoleSeeder::class);
        $this->seed(AdminPermissionSeeder::class);
        $this->seed(AdminMenuSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->admin = AdminUser::first();

        $this->model = ContentModel::create([
            'name' => '文章',
            'alias' => 'article',
            'table_name' => 'content_article',
            'sort' => 0,
            'status' => 1,
        ]);

        $this->category = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $this->model->id,
            'name' => '文章分类',
            'sort' => 0,
            'status' => 1,
        ]);

        if (! Schema::hasTable('content_article')) {
            Schema::create('content_article', function ($table) {
                $table->bigIncrements('id');
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    public function test_can_create_content(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/contents', [
                'category_id' => $this->category->id,
                'title' => '测试文章',
                'keywords' => '标签A,标签B',
                'status' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('contents', [
            'title' => '测试文章',
            'category_id' => $this->category->id,
            'keywords' => '标签A,标签B',
        ]);
    }

    public function test_can_update_content_keywords(): void
    {
        $content = Content::create([
            'category_id' => $this->category->id,
            'model_id' => $this->model->id,
            'title' => '待更新文章',
            'user_id' => $this->admin->id,
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/contents/{$content->id}", [
                'keywords' => '新关键词1,新关键词2',
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'keywords' => '新关键词1,新关键词2',
        ]);
    }

    public function test_can_create_content_with_channel_and_recommend(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/contents', [
                'category_id' => $this->category->id,
                'title' => '渠道推荐位测试文章',
                'channel' => 'PC站,微信',
                'recommend' => '首页推荐,头条',
                'status' => 0,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('contents', [
            'title' => '渠道推荐位测试文章',
            'category_id' => $this->category->id,
            'channel' => 'PC站,微信',
            'recommend' => '首页推荐,头条',
        ]);
    }

    public function test_can_update_content_channel_and_recommend(): void
    {
        $content = Content::create([
            'category_id' => $this->category->id,
            'model_id' => $this->model->id,
            'title' => '待更新渠道文章',
            'user_id' => $this->admin->id,
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/contents/{$content->id}", [
                'channel' => '手机站,APP,小程序',
                'recommend' => '精选',
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('contents', [
            'id' => $content->id,
            'channel' => '手机站,APP,小程序',
            'recommend' => '精选',
        ]);
    }

    public function test_can_get_content_detail(): void
    {
        $content = Content::create([
            'category_id' => $this->category->id,
            'model_id' => $this->model->id,
            'title' => '详情测试文章',
            'user_id' => $this->admin->id,
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson("/api/admin/contents/{$content->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0])
            ->assertJsonPath('data.title', '详情测试文章');
    }

    public function test_can_delete_content(): void
    {
        $content = Content::create([
            'category_id' => $this->category->id,
            'model_id' => $this->model->id,
            'title' => '待删除文章',
            'user_id' => $this->admin->id,
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/contents/{$content->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('contents', [
            'id' => $content->id,
        ]);
    }

    public function test_can_get_form_config(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '副标题',
            'field' => 'subtitle',
            'type' => 'varchar',
            'length' => 200,
            'form_type' => 'text',
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/contents/form-config?category_id='.$this->category->id);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('subtitle', $data[0]['field']);
    }

    public function test_category_without_model_returns_error_for_form_config(): void
    {
        $noModelCategory = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => null,
            'name' => '无模型分类',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/contents/form-config?category_id='.$noModelCategory->id);

        $response->assertStatus(200)
            ->assertJson(['code' => 40401]);
    }
}
