<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use Database\Seeders\AdminMenuSeeder;
use Database\Seeders\AdminPermissionSeeder;
use Database\Seeders\AdminRoleSeeder;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentModelFieldApiTest extends TestCase
{
    use RefreshDatabase;

    protected AdminUser $admin;

    protected ContentModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AdminRoleSeeder::class);
        $this->seed(AdminPermissionSeeder::class);
        $this->seed(AdminMenuSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->admin = AdminUser::first();

        $this->model = ContentModel::create([
            'name' => '测试模型',
            'alias' => 'test_model',
            'table_name' => 'content_test_model',
            'sort' => 0,
            'status' => 1,
        ]);

        Schema::create('content_test_model', function ($table) {
            $table->bigIncrements('id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });
    }

    public function test_can_add_field(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson("/api/admin/content-models/{$this->model->id}/fields", [
                'name' => '测试字段',
                'field' => 'test_field',
                'type' => 'varchar',
                'length' => 100,
                'form_type' => 'text',
                'sort' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseHas('content_model_fields', [
            'model_id' => $this->model->id,
            'field' => 'test_field',
        ]);
    }

    public function test_can_delete_field(): void
    {
        $field = ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '待删除字段',
            'field' => 'del_field',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson("/api/admin/content-model-fields/{$field->id}");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $this->assertDatabaseMissing('content_model_fields', [
            'id' => $field->id,
        ]);
    }

    public function test_duplicate_field_name_rejected(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '已有字段',
            'field' => 'existing_field',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 0,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->postJson("/api/admin/content-models/{$this->model->id}/fields", [
                'name' => '重复字段',
                'field' => 'existing_field',
                'type' => 'varchar',
                'length' => 100,
                'form_type' => 'text',
                'sort' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(200)
            ->assertJson(['code' => 40301]);
    }

    public function test_can_get_field_list(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '字段A',
            'field' => 'field_a',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 1,
            'status' => 1,
        ]);

        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '字段B',
            'field' => 'field_b',
            'type' => 'text',
            'form_type' => 'textarea',
            'sort' => 2,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson("/api/admin/content-models/{$this->model->id}/fields");

        $response->assertStatus(200)
            ->assertJson(['code' => 0]);

        $data = $response->json('data');
        $this->assertCount(2, $data);
    }

    public function test_字段列表输出优先使用可视化配置中的名称(): void
    {
        ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '原记录名称',
            'field' => 'field_a',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'form_config' => ['name' => '正文-英文'],
            'sort' => 1,
            'status' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson("/api/admin/content-models/{$this->model->id}/fields");

        $response->assertStatus(200)->assertJson(['code' => 0]);
        // 展示名称以可视化配置 form_config.name 为准，记录 name 保持原值不受影响
        $this->assertSame('正文-英文', $response->json('data.0.name'));
    }

    public function test_更新可视化配置名称不改字段记录且保留列数据(): void
    {
        $field = ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '原记录名称',
            'field' => 'field_a',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 1,
            'status' => 1,
        ]);

        Schema::table('content_test_model', function ($table) {
            $table->string('field_a', 100)->nullable();
        });
        DB::table('content_test_model')->insert(['field_a' => '保留数据']);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/content-model-fields/{$field->id}", [
                'form_config' => ['name' => '新名称'],
            ]);

        $response->assertStatus(200)->assertJson(['code' => 0]);

        $field->refresh();
        // 字段记录名称不被覆盖，名称仅保存在可视化配置中
        $this->assertSame('原记录名称', $field->name);
        $this->assertSame('新名称', $field->form_config['name']);
        // 列数据不受影响
        $this->assertSame('保留数据', DB::table('content_test_model')->value('field_a'));
    }

    public function test_编辑字段不提交标识与名称时可成功保存(): void
    {
        $field = ContentModelField::create([
            'model_id' => $this->model->id,
            'name' => '原名称',
            'field' => 'field_a',
            'type' => 'varchar',
            'length' => 100,
            'form_type' => 'text',
            'sort' => 1,
            'status' => 1,
        ]);

        // 模拟编辑弹窗提交：携带结构类与表单类字段，但不携带 field（禁用）与 name（由可视化配置维护）
        $response = $this->actingAs($this->admin, 'admin')
            ->putJson("/api/admin/content-model-fields/{$field->id}", [
                'type' => 'varchar',
                'length' => 100,
                'form_type' => 'tinymce',
                'sort' => 0,
                'status' => 1,
            ]);

        $response->assertStatus(200)->assertJson(['code' => 0]);
        $this->assertSame('tinymce', $field->fresh()->form_type);
        $this->assertSame('原名称', $field->fresh()->name);
    }
}
