<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Models\Category;
use App\Apps\CmsproShudong\Models\Secret;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-模型单元测试
 * 验证 Secret 模型的 fillable 赋值、visible 作用域、关联关系
 */
class ModelTest extends TestCase
{
    /**
     * 验证 Secret 模型可通过 fillable 创建记录
     */
    public function test_secret_can_be_created_with_fillable(): void
    {
        $category = Category::where('slug', 'secret-love')->first();
        $secret = Secret::create([
            'category_id' => $category->id,
            'visitor_id' => 'test-hash',
            'author_name' => '匿名同学#00001',
            'is_anonymous' => 1,
            'content' => '这是一条测试树洞',
            'status' => 1,
            'audit_status' => 1,
            'is_revealed' => 1,
        ]);
        $this->assertDatabaseHas('app_cmspro_shudong_secrets', ['id' => $secret->id]);
    }

    /**
     * 验证 visible 作用域正确过滤：仅返回 已公开+审核通过+正常状态 的记录
     */
    public function test_secret_visible_scope_filters_correctly(): void
    {
        $category = Category::first();
        Secret::create(['category_id' => $category->id, 'content' => '已公开', 'is_revealed' => 1, 'audit_status' => 1, 'status' => 1, 'author_name' => 'a']);
        Secret::create(['category_id' => $category->id, 'content' => '未公开', 'is_revealed' => 0, 'audit_status' => 1, 'status' => 1, 'author_name' => 'b']);
        Secret::create(['category_id' => $category->id, 'content' => '待审核', 'is_revealed' => 1, 'audit_status' => 0, 'status' => 1, 'author_name' => 'c']);
        Secret::create(['category_id' => $category->id, 'content' => '已删除', 'is_revealed' => 1, 'audit_status' => 1, 'status' => 0, 'author_name' => 'd']);

        $visible = Secret::visible()->get();
        $this->assertCount(1, $visible);
        $this->assertEquals('已公开', $visible->first()->content);
    }

    /**
     * 验证 Secret 与 Category 的归属关联
     */
    public function test_secret_relation_with_category(): void
    {
        $category = Category::first();
        $secret = Secret::create(['category_id' => $category->id, 'content' => '关系测试', 'author_name' => 'x']);
        $this->assertEquals($category->name, $secret->category->name);
    }
}
