<?php

namespace Tests\Unit;

use App\Enums\Status;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use App\Services\ContentModelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentModelServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ContentModelService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentModelService;
    }

    public function test_store_creates_model_and_extension_table(): void
    {
        $data = [
            'name' => '新闻模型',
            'alias' => 'news',
            'table_name' => 'content_news',
            'status' => Status::ENABLED->value,
        ];

        $result = $this->service->store($data);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('新闻模型', $result['data']['name']);
        $this->assertDatabaseHas('content_models', ['alias' => 'news']);
        $this->assertTrue(Schema::hasTable('content_news'));
        $this->assertTrue(Schema::hasColumn('content_news', 'id'));
        $this->assertTrue(Schema::hasColumn('content_news', 'create_time'));
        $this->assertTrue(Schema::hasColumn('content_news', 'update_time'));
    }

    public function test_store_rejects_duplicate_alias(): void
    {
        ContentModel::create([
            'name' => '已有模型',
            'alias' => 'news',
            'table_name' => 'content_news',
            'status' => Status::ENABLED->value,
        ]);

        $data = [
            'name' => '重复别名',
            'alias' => 'news',
            'table_name' => 'content_news2',
            'status' => Status::ENABLED->value,
        ];

        $result = $this->service->store($data);

        $this->assertNotEquals(0, $result['code']);
    }

    public function test_destroy_deletes_model_and_drops_table(): void
    {
        $model = ContentModel::create([
            'name' => '临时模型',
            'alias' => 'temp_model',
            'table_name' => 'content_temp_model',
            'status' => Status::ENABLED->value,
        ]);

        Schema::create('content_temp_model', function ($table) {
            $table->bigIncrements('id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });

        $result = $this->service->destroy($model->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('content_models', ['id' => $model->id]);
        $this->assertFalse(Schema::hasTable('content_temp_model'));
    }

    public function test_destroy_rejects_model_with_categories(): void
    {
        $model = ContentModel::create([
            'name' => '有分类的模型',
            'alias' => 'cat_model',
            'table_name' => 'content_cat_model',
            'status' => Status::ENABLED->value,
        ]);

        ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $model->id,
            'name' => '关联分类',
            'status' => Status::ENABLED->value,
        ]);

        $result = $this->service->destroy($model->id);

        $this->assertEquals(40202, $result['code']);
        $this->assertDatabaseHas('content_models', ['id' => $model->id]);
    }

    public function test_update_status_toggles(): void
    {
        $model = ContentModel::create([
            'name' => '状态测试',
            'alias' => 'status_test',
            'table_name' => 'content_status_test',
            'status' => Status::ENABLED->value,
        ]);

        $result = $this->service->updateStatus($model->id, Status::DISABLED->value);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(Status::DISABLED->value, $result['data']['status']->value);

        $result = $this->service->updateStatus($model->id, Status::ENABLED->value);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(Status::ENABLED->value, $result['data']['status']->value);
    }
}
