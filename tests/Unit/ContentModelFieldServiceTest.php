<?php

namespace Tests\Unit;

use App\Enums\Status;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use App\Services\ContentModelFieldService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentModelFieldServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ContentModelFieldService $service;

    protected ContentModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentModelFieldService;

        $this->model = ContentModel::create([
            'name' => '测试模型',
            'alias' => 'field_test',
            'table_name' => 'content_field_test',
            'status' => Status::ENABLED->value,
        ]);

        Schema::create('content_field_test', function ($table) {
            $table->bigIncrements('id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });
    }

    public function test_store_adds_field_config_and_column(): void
    {
        $data = [
            'name' => '副标题',
            'field' => 'subtitle',
            'type' => 'varchar',
            'length' => 200,
            'default_value' => null,
            'form_type' => 'text',
            'sort' => 0,
            'status' => Status::ENABLED->value,
        ];

        $result = $this->service->store($this->model->id, $data);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('subtitle', $result['data']['field']);
        $this->assertDatabaseHas('content_model_fields', [
            'model_id' => $this->model->id,
            'field' => 'subtitle',
        ]);
        $this->assertTrue(Schema::hasColumn('content_field_test', 'subtitle'));
    }

    public function test_store_rejects_duplicate_field(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '已有字段',
            'field' => 'subtitle',
            'type' => 'varchar',
            'length' => 200,
            'form_type' => 'text',
            'sort' => 0,
            'status' => Status::ENABLED->value,
        ]);

        $data = [
            'name' => '重复字段',
            'field' => 'subtitle',
            'type' => 'text',
            'form_type' => 'textarea',
            'sort' => 0,
            'status' => Status::ENABLED->value,
        ];

        $result = $this->service->store($this->model->id, $data);

        $this->assertEquals(40301, $result['code']);
    }

    public function test_update_modifies_field_config_and_column(): void
    {
        $field = ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '副标题',
            'field' => 'subtitle',
            'type' => 'varchar',
            'length' => 200,
            'form_type' => 'text',
            'sort' => 0,
            'status' => Status::ENABLED->value,
        ]);

        Schema::table('content_field_test', function ($table) {
            $table->string('subtitle', 200)->nullable();
        });

        $data = [
            'name' => '副标题-修改',
            'length' => 255,
            'form_type' => 'textarea',
        ];

        $result = $this->service->update($field->id, $data);

        $this->assertEquals(0, $result['code']);
        $this->assertEquals('副标题-修改', $result['data']['name']);
        $this->assertDatabaseHas('content_model_fields', [
            'id' => $field->id,
            'name' => '副标题-修改',
        ]);
    }

    public function test_destroy_removes_field_config_and_column(): void
    {
        $field = ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '待删字段',
            'field' => 'to_delete',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 0,
            'status' => Status::ENABLED->value,
        ]);

        Schema::table('content_field_test', function ($table) {
            $table->string('to_delete', 100)->nullable();
        });

        $result = $this->service->destroy($field->id);

        $this->assertEquals(0, $result['code']);
        $this->assertDatabaseMissing('content_model_fields', ['id' => $field->id]);
    }

    public function test_index_returns_fields_for_model(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '字段A',
            'field' => 'field_a',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 1,
            'status' => Status::ENABLED->value,
        ]);

        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '字段B',
            'field' => 'field_b',
            'type' => 'text',
            'form_type' => 'textarea',
            'sort' => 2,
            'status' => Status::ENABLED->value,
        ]);

        $result = $this->service->index($this->model->id);

        $this->assertEquals(0, $result['code']);
        $this->assertCount(2, $result['data']);
    }
}
