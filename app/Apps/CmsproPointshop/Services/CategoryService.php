<?php

namespace App\Apps\CmsproPointshop\Services;

use App\Apps\CmsproPointshop\Models\Category;
use App\Http\Responses\ApiResponse;

class CategoryService
{
    /**
     * 获取分类列表（分页）
     */
    public function getList(array $params): array
    {
        $query = Category::query();

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('sort', 'asc')->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatCategory($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取全部分类（不分页，用于下拉选择）
     */
    public function getAll(): array
    {
        $list = Category::where('status', 1)->orderBy('sort', 'asc')->get();
        return ApiResponse::success($list->map(fn($item) => $this->formatCategory($item))->toArray());
    }

    /**
     * 创建分类
     */
    public function store(array $data): array
    {
        $item = Category::create($data);
        return ApiResponse::success($this->formatCategory($item), '创建成功');
    }

    /**
     * 获取分类详情
     */
    public function show(int $id): array
    {
        $item = Category::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '分类不存在');
        }
        return ApiResponse::success($this->formatCategory($item));
    }

    /**
     * 更新分类
     */
    public function update(int $id, array $data): array
    {
        $item = Category::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '分类不存在');
        }

        $item->update($data);
        return ApiResponse::success($this->formatCategory($item), '更新成功');
    }

    /**
     * 删除分类
     */
    public function destroy(int $id): array
    {
        $item = Category::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '分类不存在');
        }

        // 检查是否有关联商品
        if ($item->goods()->count() > 0) {
            return ApiResponse::error(40003, '该分类下存在商品，无法删除');
        }

        $item->delete();
        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 切换分类状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $item = Category::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '分类不存在');
        }

        $item->update(['status' => $status]);
        return ApiResponse::success(null, '状态更新成功');
    }

    /**
     * 批量删除分类
     */
    public function batchDelete(array $ids): array
    {
        $hasGoods = \App\Apps\CmsproPointshop\Models\Goods::whereIn('category_id', $ids)->exists();
        if ($hasGoods) {
            return ApiResponse::error(40003, '选中分类中存在关联商品，无法删除');
        }

        Category::whereIn('id', $ids)->delete();
        return ApiResponse::success(null, '批量删除成功');
    }

    /**
     * 格式化分类数据
     */
    protected function formatCategory(Category $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'icon' => $item->icon,
            'sort' => $item->sort,
            'status' => $item->status->value,
            'create_time' => $item->create_time ? $item->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $item->update_time ? $item->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
