<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Category;
use Illuminate\Support\Str;

class CategoryService
{
    public function getList(array $params = []): array
    {
        $query = Category::query();

        if (!empty($params['platform'])) {
            $query->where('platform', $params['platform']);
        }

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        $categories = $query->orderBy('sort_order')->orderBy('id')->get();

        return ['code' => 0, 'msg' => 'success', 'data' => $categories];
    }

    public function getTree(array $params = []): array
    {
        $result = $this->getList($params);
        $categories = $result['data'];
        $tree = $this->buildTree($categories);
        return ['code' => 0, 'msg' => 'success', 'data' => $tree];
    }

    protected function buildTree($items, $parentId = null): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ($item['parent_id'] == $parentId) {
                $children = $this->buildTree($items, $item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }

    public function create(array $data): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (Category::where('slug', $data['slug'])->exists()) {
            return ['code' => 40101, 'msg' => '分类标识已存在'];
        }

        $category = Category::create($data);
        return ['code' => 0, 'msg' => '创建成功', 'data' => $category];
    }

    public function update(int $id, array $data): array
    {
        $category = Category::find($id);
        if (!$category) {
            return ['code' => 40102, 'msg' => '分类不存在'];
        }

        if (isset($data['slug']) && $data['slug'] !== $category->slug) {
            if (Category::where('slug', $data['slug'])->exists()) {
                return ['code' => 40101, 'msg' => '分类标识已存在'];
            }
        }

        $category->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $category];
    }

    public function destroy(int $id): array
    {
        $category = Category::find($id);
        if (!$category) {
            return ['code' => 40102, 'msg' => '分类不存在'];
        }

        if ($category->children()->exists()) {
            return ['code' => 40103, 'msg' => '该分类下有子分类，无法删除'];
        }

        if ($category->software()->exists()) {
            return ['code' => 40104, 'msg' => '该分类下有软件，无法删除'];
        }

        $category->delete();
        return ['code' => 0, 'msg' => '删除成功'];
    }
}
