<?php

namespace App\Services;

use App\Enums\ContentTagType;
use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use App\Models\Content;
use App\Models\ContentTag;
use Illuminate\Support\Collection;

class ContentTagService
{
    /**
     * 标签列表：支持按类型（channel/recommend）筛选，type 为空时返回全部
     */
    public function index(array $params): array
    {
        $query = ContentTag::query()->orderBy('sort', 'asc')->orderBy('id', 'asc');

        if (! empty($params['type'])) {
            $query->ofType($params['type']);
        }

        if (! empty($params['keyword'])) {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 各类型启用标签的名称列表，供内容表单渲染多选组
     *
     * 返回 ['channel' => [...名称], 'recommend' => [...名称]]，按 sort 升序。
     */
    public function options(): array
    {
        $tags = ContentTag::query()->enabled()
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'asc')
            ->get(['type', 'name']);

        $options = [];
        foreach (ContentTagType::cases() as $case) {
            $options[$case->value] = [];
        }

        foreach ($tags as $tag) {
            $type = $tag->type instanceof ContentTagType ? $tag->type->value : $tag->type;
            $options[$type][] = $tag->name;
        }

        return ApiResponse::success($options);
    }

    public function store(array $data): array
    {
        $exists = ContentTag::where('type', $data['type'])
            ->where('name', $data['name'])
            ->exists();

        if ($exists) {
            return ApiResponse::error(40501, '同类型下标签名称已存在');
        }

        $tag = ContentTag::create([
            'type' => $data['type'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? Status::ENABLED->value,
        ]);

        return ApiResponse::success($tag, '创建成功');
    }

    public function show(int $id): array
    {
        $tag = ContentTag::find($id);

        if (! $tag) {
            return ApiResponse::error(40502, '标签不存在');
        }

        return ApiResponse::success($tag);
    }

    public function update(int $id, array $data): array
    {
        $tag = ContentTag::find($id);

        if (! $tag) {
            return ApiResponse::error(40502, '标签不存在');
        }

        $oldType = $tag->type->value;
        $oldName = $tag->name;
        $newType = $data['type'] ?? $oldType;
        $newName = array_key_exists('name', $data) ? $data['name'] : $oldName;

        // 名称或类型变化时校验唯一性（排除自身）
        if ($newType !== $oldType || $newName !== $oldName) {
            $conflict = ContentTag::where('type', $newType)
                ->where('name', $newName)
                ->where('id', '!=', $id)
                ->exists();

            if ($conflict) {
                return ApiResponse::error(40501, '同类型下标签名称已存在');
            }
        }

        $tag->update([
            'type' => $newType,
            'name' => $newName,
            'description' => array_key_exists('description', $data) ? $data['description'] : $tag->description,
            'sort' => $data['sort'] ?? $tag->sort,
            'status' => array_key_exists('status', $data) ? $data['status'] : $tag->status,
        ]);

        // 同类型改名时同步刷新历史内容引用；跨类型变更不触碰内容数据，
        // 旧类型列中的既有值属于内容自身数据，由引用检查在删除时兜底
        if ($newType === $oldType && $newName !== $oldName) {
            $this->syncRenamedTagInContents($newType, $oldName, $newName);
        }

        return ApiResponse::success($tag, '更新成功');
    }

    public function destroy(int $id): array
    {
        $tag = ContentTag::find($id);

        if (! $tag) {
            return ApiResponse::error(40502, '标签不存在');
        }

        if ($this->countReferencingContents($tag->type->value, $tag->name) > 0) {
            return ApiResponse::error(40503, '该标签已被内容引用，不可删除；可先禁用或移除内容中的引用');
        }

        $tag->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $tag = ContentTag::find($id);

        if (! $tag) {
            return ApiResponse::error(40502, '标签不存在');
        }

        $tag->update(['status' => $status]);

        return ApiResponse::success($tag, $status === Status::ENABLED->value ? '启用成功' : '禁用成功');
    }

    public function saveSort(array $ids, array $sorts): array
    {
        foreach ($ids as $index => $id) {
            ContentTag::where('id', $id)->update([
                'sort' => isset($sorts[$index]) ? intval($sorts[$index]) : 0,
            ]);
        }

        return ApiResponse::success(null, '排序保存成功');
    }

    /**
     * 统计引用了指定标签名称的内容条数。
     *
     * contents 对应列以逗号分隔存储标签名，LIKE 粗筛候选行后在 PHP 内做
     * 整项精确匹配，避免「头条」误命中「今日头条」这类包含关系，
     * 同时保持 SQLite/MySQL 双库兼容（不使用 FIND_IN_SET 等方言函数）。
     */
    protected function countReferencingContents(string $type, string $name): int
    {
        $column = ContentTagType::from($type)->contentColumn();

        return $this->findReferencingContents($column, $name)->count();
    }

    /**
     * 查找引用指定标签名的内容（LIKE 粗筛 + 整项精确匹配），返回 id => 当前列值
     *
     * 列名来自枚举白名单、参数经绑定传递，无注入风险。
     */
    protected function findReferencingContents(string $column, string $name): Collection
    {
        $rows = Content::query()
            ->whereNotNull($column)
            ->where($column, 'like', '%'.$name.'%')
            ->pluck($column, 'id');

        $matched = [];
        foreach ($rows as $id => $value) {
            if (in_array($name, $this->splitTagValue((string) $value), true)) {
                $matched[$id] = (string) $value;
            }
        }

        return collect($matched);
    }

    /**
     * 标签改名后同步 contents 中的引用值：逐条替换整项后写回
     */
    protected function syncRenamedTagInContents(string $type, string $oldName, string $newName): void
    {
        $column = ContentTagType::from($type)->contentColumn();

        foreach ($this->findReferencingContents($column, $oldName) as $id => $value) {
            $values = $this->splitTagValue($value);
            $updated = array_map(
                fn ($v) => $v === $oldName ? $newName : $v,
                $values
            );
            // 新名称与既有项重复时去重，保持原有顺序
            $updated = array_values(array_unique($updated));

            Content::query()->where('id', $id)->update([$column => implode(',', $updated)]);
        }
    }

    /**
     * 逗号分隔标签值拆分为去空数组
     */
    protected function splitTagValue(string $value): array
    {
        $parts = array_map('trim', explode(',', $value));

        return array_values(array_filter($parts, fn ($v) => $v !== ''));
    }
}
