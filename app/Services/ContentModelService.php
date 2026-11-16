<?php

namespace App\Services;

use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use App\Models\ContentModel;
use App\Models\ContentModelField;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentModelService
{
    protected const EXPORT_TYPE = 'cmspro_content_model';

    protected const EXPORT_VERSION = 1;

    protected const FIELD_TYPES = ['varchar', 'text', 'longtext', 'int', 'decimal', 'date', 'datetime', 'json'];

    protected ContentModelFieldService $fieldService;

    public function __construct(?ContentModelFieldService $fieldService = null)
    {
        $this->fieldService = $fieldService ?? app(ContentModelFieldService::class);
    }

    public function index(array $params): array
    {
        $query = ContentModel::withCount(['fields', 'categories'])
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'desc');

        if (! empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                    ->orWhere('alias', 'like', "%{$params['keyword']}%");
            });
        }

        if (! empty($params['alias'])) {
            $query->where('alias', $params['alias']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 15;
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    public function store(array $data): array
    {
        if (ContentModel::where('alias', $data['alias'])->exists()) {
            return ApiResponse::error(40201, '模型别名已存在');
        }

        $tableName = $data['table_name'] ?? ('content_'.$data['alias']);

        $this->createExtensionTable($tableName);

        $model = ContentModel::create([
            'name' => $data['name'],
            'alias' => $data['alias'],
            'description' => $data['description'] ?? null,
            'table_name' => $tableName,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? 1,
        ]);

        return ApiResponse::success($model, '创建成功');
    }

    public function show(int $id): array
    {
        $model = ContentModel::with('fields')->find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        return ApiResponse::success($model);
    }

    public function update(int $id, array $data): array
    {
        $model = ContentModel::find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'sort' => $data['sort'] ?? null,
            'status' => $data['status'] ?? null,
            'field_config' => $data['field_config'] ?? null,
        ], fn ($value) => $value !== null);

        $model->update($updateData);

        return ApiResponse::success($model, '更新成功');
    }

    public function destroy(int $id): array
    {
        $model = ContentModel::find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        if ($model->is_default) {
            return ApiResponse::error(40204, '默认模型不可删除');
        }

        if ($model->categories()->exists()) {
            return ApiResponse::error(40202, '该模型下存在关联分类，不可删除');
        }

        if ($model->contents()->exists()) {
            return ApiResponse::error(40203, '该模型下存在关联内容，不可删除');
        }

        DB::transaction(function () use ($model) {
            $model->fields()->delete();
            $model->categories()->update(['model_id' => null]);
            $model->delete();
        });

        $this->dropExtensionTable($model->table_name);

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $model = ContentModel::find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        $model->update(['status' => $status]);

        return ApiResponse::success($model, $status === 1 ? '启用成功' : '禁用成功');
    }

    public function saveSort(array $ids, array $sorts): array
    {
        foreach ($ids as $index => $id) {
            ContentModel::where('id', $id)->update([
                'sort' => isset($sorts[$index]) ? intval($sorts[$index]) : 0,
            ]);
        }

        return ApiResponse::success(null, '排序保存成功');
    }

    /**
     * 导出模型基本信息与扩展字段配置
     */
    public function export(int $id): array
    {
        $model = ContentModel::with(['fields' => function ($query) {
            $query->orderBy('sort', 'asc')->orderBy('id', 'asc');
        }])->find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        $fields = $model->fields->map(function (ContentModelField $field) {
            return [
                'name' => $field->name,
                'field' => $field->field,
                'type' => $field->type,
                'length' => $field->length,
                'decimal_precision' => $field->decimal_precision,
                'default_value' => $field->default_value,
                'form_type' => $field->form_type,
                'form_config' => $field->form_config,
                'sort' => (int) $field->sort,
                'status' => $this->statusValue($field->status),
            ];
        })->values()->all();

        return ApiResponse::success([
            'type' => self::EXPORT_TYPE,
            'version' => self::EXPORT_VERSION,
            'exported_at' => date('Y-m-d H:i:s'),
            'model' => [
                'name' => $model->name,
                'alias' => $model->alias,
                'description' => $model->description,
            ],
            'fields' => $fields,
        ]);
    }

    /**
     * 导入模型配置文件，新建模型
     */
    public function import(array $payload, ?string $alias = null): array
    {
        $data = $this->parseImportPayload($payload);

        if (isset($data['error'])) {
            return ApiResponse::error($data['error']['code'], $data['error']['message']);
        }

        $targetAlias = trim((string) ($alias !== null && $alias !== '' ? $alias : $data['model']['alias']));
        $aliasError = $this->validateAlias($targetAlias);

        if ($aliasError !== null) {
            return ApiResponse::error(40205, $aliasError);
        }

        if (ContentModel::where('alias', $targetAlias)->exists()) {
            return ApiResponse::error(40206, "模型别名「{$targetAlias}」已存在，请填写自定义别名后重试");
        }

        $tableName = $this->resolveImportTableName($targetAlias);
        $this->createExtensionTable($tableName);

        $model = DB::transaction(function () use ($data, $targetAlias, $tableName) {
            $model = ContentModel::create([
                'name' => $data['model']['name'],
                'alias' => $targetAlias,
                'description' => $data['model']['description'],
                'table_name' => $tableName,
                'sort' => 0,
                'status' => 1,
                'is_default' => 0,
            ]);

            foreach ($data['fields'] as $fieldData) {
                ContentModelField::create(array_merge($fieldData, ['model_id' => $model->id]));
            }

            return $model;
        });

        foreach ($model->fields as $field) {
            $this->fieldService->addColumn($tableName, $field);
        }

        return ApiResponse::success($model, '导入成功');
    }

    /**
     * 导入模型配置文件，按字段标识覆盖更新指定模型
     */
    public function importInto(int $id, array $payload): array
    {
        $model = ContentModel::find($id);

        if (! $model) {
            return ApiResponse::error(40201, '模型不存在');
        }

        $data = $this->parseImportPayload($payload);

        if (isset($data['error'])) {
            return ApiResponse::error($data['error']['code'], $data['error']['message']);
        }

        $touchedFields = DB::transaction(function () use ($model, $data) {
            $model->update([
                'name' => $data['model']['name'],
                'description' => $data['model']['description'],
            ]);

            $touched = [];

            foreach ($data['fields'] as $fieldData) {
                $field = ContentModelField::where('model_id', $model->id)
                    ->where('field', $fieldData['field'])
                    ->first();

                if ($field) {
                    $field->update($fieldData);
                } else {
                    $field = ContentModelField::create(array_merge($fieldData, ['model_id' => $model->id]));
                }

                $touched[] = $field;
            }

            return $touched;
        });

        foreach ($touchedFields as $field) {
            if (Schema::hasColumn($model->table_name, $field->field)) {
                $this->fieldService->changeColumn($model->table_name, $field);
            } else {
                $this->fieldService->addColumn($model->table_name, $field);
            }
        }

        return ApiResponse::success($model->fresh(), '导入成功');
    }

    /**
     * 校验并规范化导入文件内容
     */
    protected function parseImportPayload(array $payload): array
    {
        if (($payload['type'] ?? null) !== self::EXPORT_TYPE) {
            return $this->importError('导入文件不是有效的模型配置文件');
        }

        $model = $payload['model'] ?? null;
        $fields = $payload['fields'] ?? null;

        if (! is_array($model) || ! is_array($fields)) {
            return $this->importError('导入文件格式不正确：缺少模型或字段信息');
        }

        $name = trim((string) ($model['name'] ?? ''));
        $alias = trim((string) ($model['alias'] ?? ''));

        if ($name === '' || $alias === '') {
            return $this->importError('导入文件格式不正确：模型名称或别名不能为空');
        }

        if (mb_strlen($name) > 50) {
            return $this->importError('导入文件中的模型名称不能超过 50 个字符');
        }

        $normalizedFields = [];

        foreach ($fields as $index => $field) {
            if (! is_array($field)) {
                return $this->importError('导入文件字段数据格式不正确（第 '.($index + 1).' 个字段）');
            }

            $fieldLabel = trim((string) ($field['name'] ?? ''));
            $fieldName = trim((string) ($field['field'] ?? ''));

            if ($fieldLabel === '' || $fieldName === '') {
                return $this->importError('导入文件字段名称或字段标识不能为空（第 '.($index + 1).' 个字段）');
            }

            if (! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $fieldName) || strlen($fieldName) > 50) {
                return $this->importError("字段标识「{$fieldName}」不合法，只能使用字母、数字、下划线且以字母开头");
            }

            // 同一字段标识只保留最后一条，避免重复写入
            $normalizedFields[$fieldName] = [
                'name' => mb_substr($fieldLabel, 0, 50),
                'field' => $fieldName,
                'type' => in_array($field['type'] ?? '', self::FIELD_TYPES, true) ? $field['type'] : 'varchar',
                'length' => $this->nullableInt($field['length'] ?? null),
                'decimal_precision' => $this->nullableInt($field['decimal_precision'] ?? null),
                'default_value' => $this->nullableString($field['default_value'] ?? null, 255),
                'form_type' => $this->nullableString($field['form_type'] ?? null, 30) ?? 'text',
                'form_config' => is_array($field['form_config'] ?? null) ? $field['form_config'] : null,
                'sort' => (int) ($field['sort'] ?? 0),
                'status' => (int) ($field['status'] ?? 1) === 1 ? 1 : 0,
            ];
        }

        return [
            'model' => [
                'name' => $name,
                'alias' => $alias,
                'description' => $this->nullableString($model['description'] ?? null, 255),
            ],
            'fields' => array_values($normalizedFields),
        ];
    }

    protected function validateAlias(string $alias): ?string
    {
        if ($alias === '') {
            return '模型别名不能为空';
        }

        if (mb_strlen($alias) > 40) {
            return '模型别名不能超过 40 个字符';
        }

        if (! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $alias)) {
            return '模型别名只能包含字母、数字、下划线，且以字母开头';
        }

        return null;
    }

    /**
     * 生成不冲突的扩展表名，避免与既有数据表共用
     */
    protected function resolveImportTableName(string $alias): string
    {
        $base = 'content_'.$alias;
        $tableName = $base;
        $index = 1;

        while (Schema::hasTable($tableName)) {
            $tableName = $base.'_'.$index;
            $index++;
        }

        return $tableName;
    }

    protected function importError(string $message): array
    {
        return ['error' => ['code' => 40207, 'message' => $message]];
    }

    protected function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : max(0, (int) $value);
    }

    protected function nullableString(mixed $value, int $length): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return mb_substr((string) $value, 0, $length);
    }

    protected function statusValue(mixed $status): int
    {
        return $status instanceof Status ? $status->value : (int) $status;
    }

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

    protected function dropExtensionTable(string $tableName): void
    {
        if (Schema::hasTable($tableName)) {
            Schema::dropIfExists($tableName);
        }
    }
}
