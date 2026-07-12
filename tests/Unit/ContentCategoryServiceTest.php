<?php

namespace Tests\Unit;

use App\Enums\Status;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use App\Services\ContentCategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentCategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ContentCategoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentCategoryService;
    }

    public function test_index_returns_tree_structure(): void
    {
        $parent = ContentCategory::create([
            'parent_id' => 0,
            'name' => '父级分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $child = ContentCategory::create([
            'parent_id' => $parent->id,
            'name' => '子级分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->index([]);

        $this->assertEquals(0, $result['code']);
        $tree = $result['data'];
        $this->assertCount(1, $tree);
        $this->assertEquals('父级分类', $tree[0]['name']);
        $this->assertArrayHasKey('children', $tree[0]);
        $this->assertCount(1, $tree[0]['children']);
        $this->assertEquals('子级分类', $tree[0]['children'][0]['name']);
    }

    public function test_store_creates_category(): void
    {
        $data = [
            'parent_id' => 0,
            'name' => '新建分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ];

        $result = $this->service->store($data);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('新建分类', $result['data']['name']);
        $this->assertDatabaseHas('content_categories', ['name' => '新建分类']);
    }

    public function test_store_rejects_parent_with_model(): void
    {
        $model = ContentModel::create([
            'name' => '文章模型',
            'alias' => 'article',
            'table_name' => 'content_article',
            'status' => Status::ENABLED->value,
        ]);

        $parent = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $model->id,
            'name' => '已绑定模型的分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $data = [
            'parent_id' => $parent->id,
            'name' => '子分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ];

        $result = $this->service->store($data);

        $this->assertEquals(40101, $result['code']);
        $this->assertDatabaseMissing('content_categories', ['name' => '子分类']);
    }

    public function test_destroy_rejects_category_with_children(): void
    {
        $parent = ContentCategory::create([
            'parent_id' => 0,
            'name' => '父级分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        ContentCategory::create([
            'parent_id' => $parent->id,
            'name' => '子级分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->destroy($parent->id);

        $this->assertEquals(40102, $result['code']);
        $this->assertDatabaseHas('content_categories', ['id' => $parent->id]);
    }

    public function test_destroy_deletes_empty_category(): void
    {
        $category = ContentCategory::create([
            'parent_id' => 0,
            'name' => '空分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->destroy($category->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('content_categories', ['id' => $category->id]);
    }

    public function test_update_status_toggles(): void
    {
        $category = ContentCategory::create([
            'parent_id' => 0,
            'name' => '测试分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->updateStatus($category->id, Status::DISABLED->value);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(Status::DISABLED->value, $result['data']['status']->value);

        $result = $this->service->updateStatus($category->id, Status::ENABLED->value);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(Status::ENABLED->value, $result['data']['status']->value);
    }

    public function test_tree_returns_enabled_only(): void
    {
        ContentCategory::create([
            'parent_id' => 0,
            'name' => '启用分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        ContentCategory::create([
            'parent_id' => 0,
            'name' => '禁用分类',
            'status' => Status::DISABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->tree();

        $this->assertEquals(0, $result['code']);
        $tree = $result['data'];
        $this->assertCount(1, $tree);
        $this->assertEquals('启用分类', $tree[0]['name']);
    }
}
