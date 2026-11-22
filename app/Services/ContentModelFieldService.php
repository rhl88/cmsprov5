<?php

namespace App\Services;

use App\Http\Responses\ApiResponse;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentModelFieldService
{
    protected const TYPE_MAP = [
        'varchar' => 'string',
        'text' => 'text',
        'longtext' => 'longText',
        'int' => 'integer',
        'decimal' => 'decimal',
        'date' => 'date',
        'datetime' => 'dateTime',
        'json' => 'json',
    ];

    public function index(int $modelId): array
    {
        $fields = ContentModelField::where('model_id', $modelId)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            // 展示名称统一取「可视化配置名称」优先，避免前端多处读取不一致
            ->each(function (ContentModelField $field) {
                $field->name = $this->displayName($field);
            });

        return ApiResponse::success($fields);
    }

    /**
     * 字段展示名称：优先可视化配置（form_config.name），为空时回退字段记录 name
     */
    protected function displayName(ContentModelField $field): string
    {
        $config = $field->form_config;

        if (is_array($config) && isset($config['name']) && trim((string) $config['name']) !== '') {
            return (string) $config['name'];
        }

        return (string) $field->name;
    }

    public function store(int $modelId, array $data): array
    {
        $model = ContentModel::find($modelId);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        if (ContentModelField::where('model_id', $modelId)->where('field', $data['field'])->exists()) {
            return ApiResponse::error(40301, '字段名已存在');
        }

        $field = new ContentModelField([
            'model_id' => $modelId,
            'name' => $data['name'],
            'field' => $data['field'],
            'type' => $data['type'] ?? 'varchar',
            'length' => $data['length'] ?? null,
            'decimal_precision' => $data['decimal_precision'] ?? null,
            'default_value' => $data['default_value'] ?? null,
            'form_type' => $data['form_type'] ?? 'text',
            'form_config' => $data['form_config'] ?? null,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? 1,
        ]);

        $this->addColumn($model->table_name, $field);

        return DB::transaction(function () use ($field) {
            $field->save();

            return ApiResponse::success($field, '创建成功');
        });
    }

    public function update(int $id, array $data): array
    {
        $field = ContentModelField::find($id);

        if (! $field) {
            return ApiResponse::error(40301, '字段不存在');
        }

        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'type' => $data['type'] ?? null,
            'length' => $data['length'] ?? null,
            'decimal_precision' => $data['decimal_precision'] ?? null,
            'default_value' => $data['default_value'] ?? null,
            'form_type' => $data['form_type'] ?? null,
            'form_config' => $data['form_config'] ?? null,
            'sort' => $data['sort'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn ($value) => $value !== null);

        // 仅结构相关字段实际变化时才变更物理列：仅更新可视化配置（含展示名称）、
        // 排序、状态时不再执行 ALTER TABLE，避免无谓的表重建与数据风险
        $structuralChanged = $this->isStructuralChanged($field, $updateData);

        $field->fill($updateData);

        if ($structuralChanged) {
            $this->changeColumn($field->model->table_name, $field);
        }

        return DB::transaction(function () use ($field, $updateData) {
            $field->update($updateData);

            return ApiResponse::success($field, '更新成功');
        });
    }

    /**
     * 判断本次更新是否改动物理列结构（类型、长度、小数精度、默认值）
     * 仅在真正变化时才需要变更表结构，其余属性（名称、表单类型、配置、排序、状态）不影响列定义
     */
    protected function isStructuralChanged(ContentModelField $field, array $data): bool
    {
        foreach (['type', 'length', 'decimal_precision', 'default_value'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            if ((string) $field->getAttribute($key) !== (string) $data[$key]) {
                return true;
            }
        }

        return false;
    }

    public function destroy(int $id): array
    {
        $field = ContentModelField::find($id);

        if (! $field) {
            return ApiResponse::error(40301, '字段不存在');
        }

        $tableName = $field->model->table_name;
        $columnName = $field->field;

        $this->dropColumn($tableName, $columnName);

        return DB::transaction(function () use ($field) {
            $field->delete();

            return ApiResponse::success(null, '删除成功');
        });
    }

    public function saveSort(array $ids, array $sorts): array
    {
        foreach ($ids as $index => $id) {
            ContentModelField::where('id', $id)->update([
                'sort' => isset($sorts[$index]) ? intval($sorts[$index]) : 0,
            ]);
        }

        return ApiResponse::success(null, '排序保存成功');
    }

    public function addColumn(string $tableName, ContentModelField $field): void
    {
        if (Schema::hasColumn($tableName, $field->field)) {
            return;
        }

        // 扩展表缺失时自动补建（兼容早期模型未建扩展表的场景），否则物理列无处创建
        $this->createExtensionTable($tableName);

        if (! Schema::hasTable($tableName)) {
            return;
        }

        try {
            Schema::table($tableName, function ($table) use ($field) {
                $column = $this->buildColumnDefinition($table, $field);
                $column->nullable();

                if ($field->default_value !== null && $field->default_value !== '') {
                    $column->default($field->default_value);
                }
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function changeColumn(string $tableName, ContentModelField $field): void
    {
        // 列不存在（含扩展表缺失场景）时走添加逻辑自动补建，避免编辑字段保存后物理列缺失
        if (! Schema::hasColumn($tableName, $field->field)) {
            $this->addColumn($tableName, $field);

            return;
        }

        $driver = config('database.connections.'.config('database.default').'.driver');

        if ($driver === 'sqlite') {
            return;
        }

        try {
            Schema::table($tableName, function ($table) use ($field) {
                $column = $this->buildColumnDefinition($table, $field);
                $column->nullable();

                if ($field->default_value !== null && $field->default_value !== '') {
                    $column->default($field->default_value);
                }

                $column->change();
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function dropColumn(string $tableName, string $columnName): void
    {
        if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, $columnName)) {
            return;
        }

        try {
            Schema::table($tableName, function ($table) use ($columnName) {
                $table->dropColumn($columnName);
            });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * 补建模型扩展表（仅基础字段：id、create_time、update_time）
     * 结构与 ContentModelService::createExtensionTable 保持一致
     */
    protected function createExtensionTable(string $tableName): void
    {
        if (Schema::hasTable($tableName)) {
            return;
        }

        Schema::create($tableName, function ($table) {
            $table->bigIncrements('id');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();
        });
    }

    protected function buildColumnDefinition($table, ContentModelField $field)
    {
        $schemaMethod = self::TYPE_MAP[$field->type] ?? 'string';
        $columnName = $field->field;

        return match ($schemaMethod) {
            'string' => $table->string($columnName, $field->length ?? 255),
            'text' => $table->text($columnName),
            'longText' => $table->longText($columnName),
            'integer' => $table->integer($columnName),
            'decimal' => $table->decimal($columnName, $field->length ?? 10, $field->decimal_precision ?? 2),
            'date' => $table->date($columnName),
            'dateTime' => $table->dateTime($columnName),
            'json' => $table->json($columnName),
            default => $table->string($columnName, $field->length ?? 255),
        };
    }
}
