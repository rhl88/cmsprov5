<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Http\Responses\ApiResponse;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\ContentModelField;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ContentService
{
    public function index(array $params): array
    {
        $query = Content::with(['category', 'model', 'user'])
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'desc');

        if (! empty($params['keyword'])) {
            $query->where('title', 'like', "%{$params['keyword']}%");
        }

        if (! empty($params['category_id'])) {
            $categoryId = (int) $params['category_id'];
            // include_children 用于左侧分类树：点击父级分类时按整棵子树筛选内容
            if (! empty($params['include_children'])) {
                $query->whereIn('category_id', $this->resolveCategoryIds($categoryId));
            } else {
                $query->where('category_id', $categoryId);
            }
        }

        if (! empty($params['model_id'])) {
            $query->where('model_id', $params['model_id']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        // 内容列表查询钩子：允许应用过滤查询条件
        $query = $this->hookManager()->applyFilter('content.list.query', $query);

        $perPage = $params['per_page'] ?? 15;
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    public function store(array $data): array
    {
        $category = ContentCategory::find($data['category_id']);

        if (! $category) {
            return ApiResponse::error(40100, '分类不存在');
        }

        $modelId = $data['model_id'] ?? $category->model_id;

        if (! $modelId) {
            return ApiResponse::error(40401, '该分类未绑定模型');
        }

        // 内容创建前钩子：允许应用改写入库数据
        $data = $this->hookManager()->applyFilter('content.before_create', $data);

        $content = DB::transaction(function () use ($data, $modelId) {
            $content = Content::create([
                'category_id' => $data['category_id'],
                'model_id' => $modelId,
                'title' => $data['title'],
                'content' => $data['content'] ?? null,
                'summary' => $data['summary'] ?? null,
                'keywords' => $data['keywords'] ?? null,
                'image' => $data['image'] ?? null,
                'author' => $data['author'] ?? null,
                'source' => $data['source'] ?? null,
                'publish_at' => $data['publish_at'] ?? null,
                'sort' => $data['sort'] ?? 0,
                'channel' => $data['channel'] ?? null,
                'recommend' => $data['recommend'] ?? null,
                'status' => $data['status'] ?? ContentStatus::DRAFT->value,
                'user_id' => $data['user_id'],
            ]);

            $this->insertExtensionData($content, $data);

            return $content;
        });

        // 内容创建后钩子：事务提交后触发，避免副作用被回滚
        $this->hookManager()->doAction('content.after_create', $content);

        return ApiResponse::success($content, '创建成功');
    }

    public function show(int $id): array
    {
        $content = Content::with(['category', 'model', 'user'])->find($id);

        if (! $content) {
            return ApiResponse::error(40302, '内容不存在');
        }

        $extensionData = $this->getExtensionData($content);

        $contentArray = $content->toArray();
        $contentArray['extension'] = $extensionData;

        return ApiResponse::success($contentArray);
    }

    public function update(int $id, array $data): array
    {
        $content = Content::find($id);

        if (! $content) {
            return ApiResponse::error(40302, '内容不存在');
        }

        // 内容更新前钩子：允许应用改写更新数据
        $data = $this->hookManager()->applyFilter('content.before_update', $data, $content);

        DB::transaction(function () use ($content, $data) {
            $content->update([
                'category_id' => $data['category_id'] ?? $content->category_id,
                'title' => $data['title'] ?? $content->title,
                'content' => $data['content'] ?? $content->content,
                'summary' => $data['summary'] ?? $content->summary,
                'keywords' => $data['keywords'] ?? $content->keywords,
                'image' => $data['image'] ?? $content->image,
                'author' => $data['author'] ?? $content->author,
                'source' => $data['source'] ?? $content->source,
                'publish_at' => $data['publish_at'] ?? $content->publish_at,
                'sort' => $data['sort'] ?? $content->sort,
                'channel' => $data['channel'] ?? $content->channel,
                'recommend' => $data['recommend'] ?? $content->recommend,
                'status' => $data['status'] ?? $content->status,
            ]);

            $this->updateExtensionData($content, $data);
        });

        // 内容更新后钩子：事务提交后触发
        $this->hookManager()->doAction('content.after_update', $content);

        return ApiResponse::success($content, '更新成功');
    }

    public function destroy(int $id): array
    {
        $content = Content::find($id);

        if (! $content) {
            return ApiResponse::error(40302, '内容不存在');
        }

        // 内容删除前钩子：允许应用做关联校验或备份
        $this->hookManager()->doAction('content.before_delete', $content);

        DB::transaction(function () use ($content) {
            $this->deleteExtensionData($content);
            $content->delete();
        });

        // 内容删除后钩子：事务提交后触发，用于级联清理
        $this->hookManager()->doAction('content.after_delete', $content);

        return ApiResponse::success(null, '删除成功');
    }

    public function batchDelete(array $ids): array
    {
        // 批量删除前先加载所有待删内容，避免事务内 delete 后 before_delete 拿不到对象
        $contents = Content::whereIn('id', $ids)->get();

        DB::transaction(function () use ($contents) {
            foreach ($contents as $content) {
                // 内容删除前钩子：与单条 destroy 保持一致
                $this->hookManager()->doAction('content.before_delete', $content);
                $this->deleteExtensionData($content);
                $content->delete();
            }
        });

        // 内容删除后钩子：事务提交后触发，用于级联清理
        foreach ($contents as $content) {
            $this->hookManager()->doAction('content.after_delete', $content);
        }

        return ApiResponse::success(null, '批量删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $content = Content::find($id);

        if (! $content) {
            return ApiResponse::error(40302, '内容不存在');
        }

        // 内容状态变更前钩子：允许应用拦截发布（如敏感词审核）
        $status = $this->hookManager()->applyFilter('content.before_update_status', $status, $content);

        $updateData = ['status' => $status];

        if ($status === ContentStatus::PUBLISHED->value && ! $content->publish_at) {
            $updateData['publish_at'] = now();
        }

        $content->update($updateData);

        // 内容状态变更后钩子：用于发布事件、订阅推送
        $this->hookManager()->doAction('content.after_update_status', $content, $status);

        return ApiResponse::success($content, '操作成功');
    }

    /**
     * 移动内容到指定分类
     * 仅允许移动到与内容模型一致且已绑定模型的分类
     */
    public function move(int $id, int $categoryId): array
    {
        $content = Content::find($id);

        if (! $content) {
            return ApiResponse::error(40302, '内容不存在');
        }

        $category = ContentCategory::find($categoryId);

        if (! $category) {
            return ApiResponse::error(40100, '目标分类不存在');
        }

        if (! $category->model_id) {
            return ApiResponse::error(40401, '目标分类未绑定内容模型，无法移动');
        }

        if ((int) $category->model_id !== (int) $content->model_id) {
            return ApiResponse::error(40105, '目标分类的内容模型与当前内容不一致，禁止移动');
        }

        if ((int) $content->category_id === (int) $categoryId) {
            return ApiResponse::error(40106, '内容已在该分类下，无需移动');
        }

        $content->update(['category_id' => $categoryId]);

        return ApiResponse::success($content, '移动成功');
    }

    public function getFormConfig(int $categoryId): array
    {
        $category = ContentCategory::find($categoryId);

        if (! $category || ! $category->model_id) {
            return ApiResponse::error(40401, '该分类未绑定模型');
        }

        $fields = ContentModelField::where('model_id', $category->model_id)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        return ApiResponse::success($fields);
    }

    protected function insertExtensionData(Content $content, array $data): void
    {
        $model = $content->model;

        if (! $model || ! Schema::hasTable($model->table_name)) {
            return;
        }

        $columns = Schema::getColumnListing($model->table_name);
        $excluded = ['id', 'create_time', 'update_time'];
        $extensionData = ['id' => $content->id];
        $extPayload = $data['extension'] ?? [];

        foreach ($columns as $column) {
            if (! in_array($column, $excluded) && array_key_exists($column, $extPayload)) {
                $extensionData[$column] = $extPayload[$column];
            }
        }

        if (count($extensionData) > 1) {
            $extensionData['create_time'] = now();
            $extensionData['update_time'] = now();
            DB::table($model->table_name)->insert($extensionData);
        }
    }

    protected function updateExtensionData(Content $content, array $data): void
    {
        $model = $content->model;

        if (! $model || ! Schema::hasTable($model->table_name)) {
            return;
        }

        $columns = Schema::getColumnListing($model->table_name);
        $excluded = ['id', 'create_time', 'update_time'];
        $extensionData = [];
        $extPayload = $data['extension'] ?? [];

        foreach ($columns as $column) {
            if (! in_array($column, $excluded) && array_key_exists($column, $extPayload)) {
                $extensionData[$column] = $extPayload[$column];
            }
        }

        if (empty($extensionData)) {
            return;
        }

        $extensionData['update_time'] = now();

        // upsert 模式：先尝试更新，若目标行不存在则插入
        $affected = DB::table($model->table_name)->where('id', $content->id)->update($extensionData);

        if ($affected === 0) {
            // 行不存在，执行插入（兼容旧数据无扩展记录的场景）
            $insertData = array_merge(['id' => $content->id], $extensionData);
            $insertData['create_time'] = now();
            DB::table($model->table_name)->insert($insertData);
        }
    }

    protected function getExtensionData(Content $content): ?object
    {
        $model = $content->model;

        if (! $model || ! Schema::hasTable($model->table_name)) {
            return null;
        }

        return DB::table($model->table_name)->where('id', $content->id)->first();
    }

    protected function deleteExtensionData(Content $content): void
    {
        $model = $content->model;

        if (! $model || ! Schema::hasTable($model->table_name)) {
            return;
        }

        DB::table($model->table_name)->where('id', $content->id)->delete();
    }

    /**
     * 获取指定分类及其全部下级分类 ID（含自身），用于按分类树筛选内容
     */
    protected function resolveCategoryIds(int $categoryId): array
    {
        $childrenMap = [];
        foreach (ContentCategory::query()->get(['id', 'parent_id']) as $category) {
            $childrenMap[(int) $category->parent_id][] = (int) $category->id;
        }

        $ids = [];
        $queue = [$categoryId];
        while ($queue) {
            $id = array_shift($queue);
            if (in_array($id, $ids, true)) {
                continue;
            }
            $ids[] = $id;
            foreach ($childrenMap[$id] ?? [] as $childId) {
                $queue[] = $childId;
            }
        }

        return $ids;
    }

    /**
     * 获取 HookManager 实例
     *
     * 通过容器获取而非构造函数注入，保持 Service 可被 `new` 直接实例化，
     * 避免破坏现有测试（ContentServiceTest::setUp 使用 `new ContentService`）。
     * 未注册任何钩子回调时，applyFilter 原样返回值，doAction 空操作，绝对安全。
     */
    protected function hookManager(): HookManager
    {
        return app(HookManager::class);
    }
}
