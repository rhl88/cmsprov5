<?php

namespace Tests\Unit;

use App\Enums\ContentStatus;
use App\Enums\Status;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use App\Services\ContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ContentService $service;

    protected ContentModel $articleModel;

    protected ContentCategory $articleCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentService;

        // 内容模型扩展表由管理功能动态建表、无迁移文件，测试环境需自建（与
        // ContentModelService::createExtensionTable 同构，另含本测试用到的扩展列）
        Schema::dropIfExists('content_article');
        Schema::create('content_article', function ($table) {
            $table->bigIncrements('id');
            $table->string('subtitle', 200)->nullable();
            $table->string('keywords', 200)->nullable();
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });

        $this->articleModel = ContentModel::create([
            'name' => '文章模型',
            'alias' => 'article',
            'table_name' => 'content_article',
            'status' => Status::ENABLED->value,
        ]);

        $this->articleCategory = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => $this->articleModel->id,
            'name' => '文章分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('content_article');

        parent::tearDown();
    }

    public function test_store_creates_content_in_both_tables(): void
    {
        $data = [
            'category_id' => $this->articleCategory->id,
            'title' => '测试文章',
            'content' => '文章正文',
            'status' => ContentStatus::DRAFT->value,
            'user_id' => 1,
            'extension' => [
                'subtitle' => '副标题内容',
                'keywords' => '关键词1,关键词2',
            ],
        ];

        $result = $this->service->store($data);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('测试文章', $result['data']['title']);
        $this->assertEquals($this->articleModel->id, $result['data']['model_id']);
        $this->assertDatabaseHas('contents', [
            'title' => '测试文章',
            'category_id' => $this->articleCategory->id,
            'model_id' => $this->articleModel->id,
        ]);

        $contentId = $result['data']['id'];
        $extensionData = DB::table('content_article')->where('id', $contentId)->first();
        $this->assertNotNull($extensionData);
        $this->assertEquals('副标题内容', $extensionData->subtitle);
        $this->assertEquals('关键词1,关键词2', $extensionData->keywords);
    }

    public function test_show_returns_content_with_extension_data(): void
    {
        $content = Content::create([
            'category_id' => $this->articleCategory->id,
            'model_id' => $this->articleModel->id,
            'title' => '详情测试文章',
            'content' => '正文内容',
            'status' => ContentStatus::DRAFT->value,
            'user_id' => 1,
        ]);

        DB::table('content_article')->insert([
            'id' => $content->id,
            'subtitle' => '扩展副标题',
            'keywords' => '扩展关键词',
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $result = $this->service->show($content->id);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('详情测试文章', $result['data']['title']);
        $this->assertNotNull($result['data']['extension']);
        $this->assertEquals('扩展副标题', $result['data']['extension']->subtitle);
        $this->assertEquals('扩展关键词', $result['data']['extension']->keywords);
    }

    public function test_destroy_deletes_from_both_tables(): void
    {
        $content = Content::create([
            'category_id' => $this->articleCategory->id,
            'model_id' => $this->articleModel->id,
            'title' => '待删除文章',
            'status' => ContentStatus::DRAFT->value,
            'user_id' => 1,
        ]);

        DB::table('content_article')->insert([
            'id' => $content->id,
            'subtitle' => '待删除副标题',
            'create_time' => now(),
            'update_time' => now(),
        ]);

        $result = $this->service->destroy($content->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('contents', ['id' => $content->id]);
        $this->assertNull(DB::table('content_article')->where('id', $content->id)->first());
    }

    public function test_update_status_publishes_with_timestamp(): void
    {
        $content = Content::create([
            'category_id' => $this->articleCategory->id,
            'model_id' => $this->articleModel->id,
            'title' => '状态测试文章',
            'status' => ContentStatus::DRAFT->value,
            'user_id' => 1,
        ]);

        $result = $this->service->updateStatus($content->id, ContentStatus::PUBLISHED->value);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals(ContentStatus::PUBLISHED->value, $result['data']['status']->value);
        $this->assertNotNull($result['data']['publish_at']);
    }

    public function test_get_form_config_returns_model_fields(): void
    {
        ContentModelField::create([
            'model_id' => $this->articleModel->id,
            'name' => '副标题',
            'field' => 'subtitle',
            'type' => 'varchar',
            'length' => 200,
            'form_type' => 'text',
            'sort' => 1,
            'status' => Status::ENABLED->value,
        ]);

        ContentModelField::create([
            'model_id' => $this->articleModel->id,
            'name' => '关键词',
            'field' => 'keywords',
            'type' => 'varchar',
            'length' => 200,
            'form_type' => 'text',
            'sort' => 2,
            'status' => Status::ENABLED->value,
        ]);

        $result = $this->service->getFormConfig($this->articleCategory->id);

        $this->assertEquals(0, $result['code']);
        $this->assertCount(2, $result['data']);
        $this->assertEquals('subtitle', $result['data'][0]['field']);
        $this->assertEquals('keywords', $result['data'][1]['field']);
    }

    public function test_get_form_config_rejects_unbound_category(): void
    {
        $unboundCategory = ContentCategory::create([
            'parent_id' => 0,
            'model_id' => null,
            'name' => '未绑定模型分类',
            'status' => Status::ENABLED->value,
            'sort' => 0,
        ]);

        $result = $this->service->getFormConfig($unboundCategory->id);

        $this->assertEquals(40401, $result['code']);
    }
}
