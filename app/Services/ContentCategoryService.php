<?php

namespace App\Services;

use App\Enums\Status;
use App\Http\Responses\ApiResponse;
use App\Models\Content;
use App\Models\ContentCategory;
use App\Traits\HasTree;
use Illuminate\Support\Facades\DB;

class ContentCategoryService
{
    public function index(array $params): array
    {
        $query = ContentCategory::with('model')->orderBy('sort', 'asc')->orderBy('id', 'desc');

        if (! empty($params['keyword'])) {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $categories = $query->get();
        $tree = HasTree::buildTree($categories->toArray());

        return ApiResponse::success($tree);
    }

    public function tree(): array
    {
        $categories = ContentCategory::where('status', Status::ENABLED)
            ->with('model:id,name,alias')
            ->orderBy('sort', 'asc')
            ->get();

        $tree = HasTree::buildTree($categories->toArray());

        $this->appendModelInfo($tree);

        return ApiResponse::success($tree);
    }

    private function appendModelInfo(array &$items): void
    {
        foreach ($items as &$item) {
            if (! empty($item['model'])) {
                $item['model_name'] = $item['model']['name'] ?? '';
                $item['model_alias'] = $item['model']['alias'] ?? '';
            } else {
                $item['model_name'] = '';
                $item['model_alias'] = '';
            }
            unset($item['model']);
            if (! empty($item['children'])) {
                $this->appendModelInfo($item['children']);
            }
        }
    }

    public function store(array $data): array
    {
        $parentId = $data['parent_id'] ?? 0;

        if ($parentId > 0) {
            $parent = ContentCategory::find($parentId);
            if (! $parent) {
                return ApiResponse::error(40100, '父级分类不存在');
            }
            if ($parent->model_id) {
                return ApiResponse::error(40101, '已绑定模型的分类不允许添加子分类');
            }
        }

        $category = ContentCategory::create([
            'parent_id' => $parentId,
            'model_id' => $data['model_id'] ?? null,
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'image' => $data['image'] ?? null,
            'description' => $data['description'] ?? null,
            'sort' => $data['sort'] ?? 0,
            'status' => $data['status'] ?? Status::ENABLED->value,
        ]);

        return ApiResponse::success($category, '创建成功');
    }

    public function show(int $id): array
    {
        $category = ContentCategory::with('model')->find($id);

        if (! $category) {
            return ApiResponse::error(40100, '分类不存在');
        }

        return ApiResponse::success($category);
    }

    public function update(int $id, array $data): array
    {
        $category = ContentCategory::find($id);

        if (! $category) {
            return ApiResponse::error(40100, '分类不存在');
        }

        $oldModelId = $category->model_id;
        $newModelId = array_key_exists('model_id', $data) ? $data['model_id'] : $oldModelId;

        if ($oldModelId && $newModelId != $oldModelId && Content::where('category_id', $id)->exists()) {
            return ApiResponse::error(40104, '该分类下已有内容数据，请先移动或删除内容后再更换/解绑模型');
        }

        $category->update([
            'parent_id' => array_key_exists('parent_id', $data) ? $data['parent_id'] : $category->parent_id,
            'model_id' => $newModelId,
            'name' => array_key_exists('name', $data) ? $data['name'] : $category->name,
            'icon' => array_key_exists('icon', $data) ? $data['icon'] : $category->icon,
            'image' => array_key_exists('image', $data) ? $data['image'] : $category->image,
            'description' => array_key_exists('description', $data) ? $data['description'] : $category->description,
            'sort' => array_key_exists('sort', $data) ? $data['sort'] : $category->sort,
            'status' => array_key_exists('status', $data) ? $data['status'] : $category->status,
        ]);

        return ApiResponse::success($category, '更新成功');
    }

    public function destroy(int $id): array
    {
        $category = ContentCategory::find($id);

        if (! $category) {
            return ApiResponse::error(40100, '分类不存在');
        }

        if (ContentCategory::where('parent_id', $id)->exists()) {
            return ApiResponse::error(40102, '该分类下有子分类，不可删除');
        }

        if (Content::where('category_id', $id)->exists()) {
            return ApiResponse::error(40103, '该分类下有内容，不可删除');
        }

        $category->delete();

        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $category = ContentCategory::find($id);

        if (! $category) {
            return ApiResponse::error(40100, '分类不存在');
        }

        $category->update(['status' => $status]);

        return ApiResponse::success($category, $status === Status::ENABLED->value ? '启用成功' : '禁用成功');
    }

    public function saveSort(array $ids, array $sorts): array
    {
        foreach ($ids as $index => $id) {
            ContentCategory::where('id', $id)->update([
                'sort' => isset($sorts[$index]) ? intval($sorts[$index]) : 0,
            ]);
        }

        return ApiResponse::success(null, '排序保存成功');
    }

    /**
     * 批量删除分类：选中分类及其所有子分类一并删除
     */
    public function batchDelete(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if (! ContentCategory::whereIn('id', $ids)->exists()) {
            return ApiResponse::error(40100, '分类不存在');
        }

        $allIds = $this->collectSubtreeIds($ids);

        // 子分类同样不能残留内容，存在内容时整体拒绝，避免内容失去归属
        $contentCategoryId = Content::whereIn('category_id', $allIds)->value('category_id');

        if ($contentCategoryId) {
            $name = ContentCategory::where('id', $contentCategoryId)->value('name');

            return ApiResponse::error(40103, "分类「{$name}」下存在内容，请先删除或移动内容后再批量删除");
        }

        DB::transaction(function () use ($allIds) {
            ContentCategory::whereIn('id', $allIds)->delete();
        });

        return ApiResponse::success(['deleted' => count($allIds)], '批量删除成功');
    }

    /**
     * 批量移动分类：仅更新所选分类的父级，其子分类保持原有上下级关系
     */
    public function batchMove(array $ids, int $parentId): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $categories = ContentCategory::whereIn('id', $ids)->get();

        if ($categories->count() !== count($ids)) {
            return ApiResponse::error(40100, '存在无效的分类');
        }

        if ($parentId > 0) {
            $parent = ContentCategory::find($parentId);

            if (! $parent) {
                return ApiResponse::error(40100, '目标分类不存在');
            }

            if ($parent->model_id) {
                return ApiResponse::error(40101, '已绑定模型的分类不允许添加子分类');
            }

            if (in_array($parentId, $this->collectSubtreeIds($ids), true)) {
                return ApiResponse::error(40107, '不能移动到所选分类自身或其子分类下');
            }
        }

        // 前端勾选父级时会级联带上全部子分类，若对集合内每个节点统一改父级，子树会被拍平到目标层级；
        // 此处只移动顶层节点（父级不在本次集合内），子孙节点 parent_id 保持不变，随父级整体移动
        $idSet = array_fill_keys($ids, true);
        $rootIds = $categories->filter(function (ContentCategory $category) use ($idSet) {
            return ! isset($idSet[$category->parent_id]);
        })->pluck('id')->all();

        DB::transaction(function () use ($rootIds, $parentId) {
            ContentCategory::whereIn('id', $rootIds)->update(['parent_id' => $parentId]);
        });

        return ApiResponse::success(['moved' => count($rootIds)], '批量移动成功');
    }

    /**
     * 收集给定分类及其全部下级分类 ID
     */
    private function collectSubtreeIds(array $ids): array
    {
        $allIds = $ids;
        $queue = $ids;

        while ($queue) {
            $children = ContentCategory::whereIn('parent_id', $queue)->pluck('id')->all();
            $children = array_values(array_diff($children, $allIds));

            if (empty($children)) {
                break;
            }

            $allIds = array_merge($allIds, $children);
            $queue = $children;
        }

        return $allIds;
    }
}
