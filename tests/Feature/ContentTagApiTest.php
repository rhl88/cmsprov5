<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use App\Models\ContentTag;
use Database\Seeders\AdminMenuSeeder;
use Database\Seeders\AdminPermissionSeeder;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentTagApiTest extends TestCase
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

    public function test_can_create_tag(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-tags', [
                'type' => 'channel',
                'name' => '视频号',
                'sort' => 5,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_tags', [
            'type' => 'channel',
            'name' => '视频号',
        ]);
    }

    public function test_duplicate_name_in_same_type_rejected(): void
    {
        ContentTag::create(['type' => 'recommend', 'name' => '头条', 'sort' => 0, 'status' => 1]);

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-tags', [
                'type' => 'recommend',
                'name' => '头条',
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 40501]);
    }

    public function test_invalid_type_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson('/api/admin/content-tags', [
                'type' => 'unknown',
                'name' => '非法类型',
            ]);

        $response->assertStatus(422);
    }

    public function test_index_filters_by_type(): void
    {
        ContentTag::create(['type' => 'channel', 'name' => 'PC站', 'sort' => 0, 'status' => 1]);
        ContentTag::create(['type' => 'recommend', 'name' => '精选', 'sort' => 0, 'status' => 1]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/content-tags?type=channel');

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $items = $response->json('data.items');
        $this->assertCount(1, $items);
        $this->assertEquals('PC站', $items[0]['name']);
        $this->assertEquals('channel', $items[0]['type']);
    }

    public function test_options_returns_only_enabled_names(): void
    {
        ContentTag::create(['type' => 'channel', 'name' => 'APP', 'sort' => 1, 'status' => 1]);
        ContentTag::create(['type' => 'channel', 'name' => '停用渠道', 'sort' => 2, 'status' => 0]);
        ContentTag::create(['type' => 'recommend', 'name' => '置顶', 'sort' => 1, 'status' => 1]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson('/api/admin/content-tags/options');

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertEquals(['APP'], $response->json('data.channel'));
        $this->assertEquals(['置顶'], $response->json('data.recommend'));
    }

    public function test_can_update_tag_and_sync_content_reference(): void
    {
        $tag = ContentTag::create(['type' => 'recommend', 'name' => '头条', 'sort' => 0, 'status' => 1]);

        $model = ContentModel::create([
            'name' => '文章', 'alias' => 'article', 'table_name' => 'content_article_tagtest',
            'sort' => 0, 'status' => 1,
        ]);
        $category = ContentCategory::create([
            'parent_id' => 0, 'model_id' => $model->id, 'name' => '文章分类', 'sort' => 0, 'status' => 1,
        ]);
        Content::create([
            'category_id' => $category->id,
            'model_id' => $model->id,
            'title' => '引用头条的内容',
            'user_id' => $this->admin->id,
            'recommend' => '头条,精选',
            'sort' => 0,
            'status' => 0,
        ]);
        // 名称包含「头条」但非整项，不应被误改
        Content::create([
            'category_id' => $category->id,
            'model_id' => $model->id,
            'title' => '今日头条的内容',
            'user_id' => $this->admin->id,
            'recommend' => '今日头条',
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/content-tags/{$tag->id}", [
                'name' => '首条',
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_tags', ['id' => $tag->id, 'name' => '首条']);
        // 整项引用被同步改名
        $this->assertDatabaseHas('contents', ['title' => '引用头条的内容', 'recommend' => '首条,精选']);
        // 包含关系的值不受影响
        $this->assertDatabaseHas('contents', ['title' => '今日头条的内容', 'recommend' => '今日头条']);
    }

    public function test_tag_referenced_by_content_cannot_be_deleted(): void
    {
        $tag = ContentTag::create(['type' => 'channel', 'name' => '微信', 'sort' => 0, 'status' => 1]);

        $model = ContentModel::create([
            'name' => '文章', 'alias' => 'article2', 'table_name' => 'content_article_tagtest2',
            'sort' => 0, 'status' => 1,
        ]);
        $category = ContentCategory::create([
            'parent_id' => 0, 'model_id' => $model->id, 'name' => '分类2', 'sort' => 0, 'status' => 1,
        ]);
        Content::create([
            'category_id' => $category->id,
            'model_id' => $model->id,
            'title' => '引用微信的内容',
            'user_id' => $this->admin->id,
            'channel' => '微信,APP',
            'sort' => 0,
            'status' => 0,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-tags/{$tag->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 40503]);

        $this->assertDatabaseHas('content_tags', ['id' => $tag->id]);
    }

    public function test_unreferenced_tag_can_be_deleted(): void
    {
        $tag = ContentTag::create(['type' => 'channel', 'name' => '小程序', 'sort' => 0, 'status' => 1]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-tags/{$tag->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('content_tags', ['id' => $tag->id]);
    }

    public function test_can_toggle_tag_status(): void
    {
        $tag = ContentTag::create(['type' => 'recommend', 'name' => '精选', 'sort' => 0, 'status' => 1]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/content-tags/{$tag->id}/status", ['status' => 0]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_tags', ['id' => $tag->id, 'status' => 0]);
    }

    public function test_content_tag_menu_seeded_under_content_group(): void
    {
        $menu = \Illuminate\Support\Facades\DB::table('admin_menus')
            ->where('path', '/admin/content-tag')
            ->first();

        $this->assertNotNull($menu, '渠道推荐菜单应存在');
        $this->assertEquals('渠道推荐', $menu->name);
        $this->assertEquals(30, (int) $menu->parent_id, '应挂在内容管理目录下');
        $this->assertEquals(3, (int) $menu->sort, '排序应为3（内容分类之后）');
    }
}
