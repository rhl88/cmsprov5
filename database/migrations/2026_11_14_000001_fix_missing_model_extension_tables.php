<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 数据修复迁移：补建缺失的模型扩展表及物理列
 *
 * 背景：早期创建的内容模型未生成扩展表（content_xxx），内容保存时
 * insertExtensionData/updateExtensionData 检测表缺失直接跳过，导致扩展
 * 字段数据静默丢失（保存后再次编辑为空）。服务层已增加自愈逻辑
 * （addColumn/changeColumn 表缺失时自动补建），但仅覆盖后续字段变更场景，
 * 存量模型不会自动触发，故通过本迁移做一次性全量补齐。
 *
 * 幂等：表/列已存在时跳过，可重复执行；列类型映射与服务层
 * ContentModelFieldService::buildColumnDefinition 保持一致。
 */
return new class extends Migration
{
    public function up(): void
    {
        $typeMap = [
            'varchar' => 'string',
            'text' => 'text',
            'longtext' => 'longText',
            'int' => 'integer',
            'decimal' => 'decimal',
            'date' => 'date',
            'datetime' => 'dateTime',
            'json' => 'json',
        ];

        foreach (DB::table('content_models')->get() as $model) {
            $tableName = $model->table_name;

            if (empty($tableName)) {
                continue;
            }

            if (! Schema::hasTable($tableName)) {
                Schema::create($tableName, function ($table) {
                    $table->bigIncrements('id');
                    $table->timestamp('create_time')->nullable();
                    $table->timestamp('update_time')->nullable();
                });
            }

            $fields = DB::table('content_model_fields')
                ->where('model_id', $model->id)
                ->get();

            foreach ($fields as $field) {
                if (Schema::hasColumn($tableName, $field->field)) {
                    continue;
                }

                Schema::table($tableName, function ($table) use ($field, $typeMap) {
                    $schemaMethod = $typeMap[$field->type] ?? 'string';

                    $column = match ($schemaMethod) {
                        'string' => $table->string($field->field, $field->length ?? 255),
                        'text' => $table->text($field->field),
                        'longText' => $table->longText($field->field),
                        'integer' => $table->integer($field->field),
                        'decimal' => $table->decimal($field->field, $field->length ?? 10, $field->decimal_precision ?? 2),
                        'date' => $table->date($field->field),
                        'dateTime' => $table->dateTime($field->field),
                        'json' => $table->json($field->field),
                        default => $table->string($field->field, $field->length ?? 255),
                    };
                    $column->nullable();

                    if ($field->default_value !== null && $field->default_value !== '') {
                        $column->default($field->default_value);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        // 数据修复类迁移不回滚：补建的表/列可能已承载业务数据，删除会导致数据丢失
    }
};
