<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * 返回版块列表页面，传入版块树形结构
     */
    public function index()
    {
        $categories = Category::with('children')
            ->where('parent_id', 0)
            ->orderBy('sort', 'asc')
            ->get();

        return view('cmspro.forum::Admin.categories.index', compact('categories'));
    }

    /**
     * 返回创建版块表单页面
     */
    public function create()
    {
        $parentCategories = Category::where('parent_id', 0)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->get();

        return view('cmspro.forum::Admin.categories.form', compact('parentCategories'));
    }

    /**
     * 创建版块，验证 name/slug 必填，slug 唯一
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|unique:app_cmspro_forum_categories,slug',
            'parent_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) {
                    // parent_id=0 表示顶级版块，跳过存在性校验
                    if ($value != 0 && !Category::where('id', $value)->exists()) {
                        $fail('选择的父级版块不存在');
                    }
                },
            ],
            'description' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ], [
            'name.required' => '版块名称不能为空',
            'slug.required' => 'URL标识不能为空',
            'slug.unique' => 'URL标识已存在',
        ]);

        $category = Category::create([
            'parent_id' => $validated['parent_id'] ?? 0,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? '',
            'icon' => $validated['icon'] ?? '',
            'sort' => $validated['sort'] ?? 0,
            'status' => $validated['status'] ?? 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '版块创建成功', 'data' => $category]);
    }

    /**
     * 返回编辑版块表单页面
     */
    public function edit($id)
    {
        $category = Category::findOrFail($id);
        $parentCategories = Category::where('parent_id', 0)
            ->where('id', '!=', $id)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->get();

        return view('cmspro.forum::Admin.categories.form', compact('category', 'parentCategories'));
    }

    /**
     * 获取单个版块详情
     */
    public function show($id)
    {
        $category = Category::findOrFail($id);
        return response()->json(['code' => 0, 'msg' => '', 'data' => $category]);
    }

    /**
     * 更新版块
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'slug' => 'required|string|max:50|unique:app_cmspro_forum_categories,slug,' . $id,
            'parent_id' => [
                'nullable',
                'integer',
                function ($attribute, $value, $fail) {
                    // parent_id=0 表示顶级版块，跳过存在性校验
                    if ($value != 0 && !Category::where('id', $value)->exists()) {
                        $fail('选择的父级版块不存在');
                    }
                },
            ],
            'description' => 'nullable|string|max:255',
            'icon' => 'nullable|string|max:100',
            'sort' => 'nullable|integer',
            'status' => 'nullable|integer|in:0,1',
        ], [
            'name.required' => '版块名称不能为空',
            'slug.required' => 'URL标识不能为空',
            'slug.unique' => 'URL标识已存在',
        ]);

        // 防止将版块设置为自己的子版块
        if (!empty($validated['parent_id']) && $validated['parent_id'] == $id) {
            return response()->json(['code' => 1, 'msg' => '不能将版块设置为自己的子版块', 'data' => null]);
        }

        $category->update([
            'parent_id' => $validated['parent_id'] ?? 0,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? '',
            'icon' => $validated['icon'] ?? '',
            'sort' => $validated['sort'] ?? 0,
            'status' => $validated['status'] ?? 1,
        ]);

        return response()->json(['code' => 0, 'msg' => '版块更新成功', 'data' => $category]);
    }

    /**
     * 删除版块（含子版块检查）
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        // 检查是否有子版块
        if ($category->children()->count() > 0) {
            return response()->json(['code' => 1, 'msg' => '该版块下存在子版块，无法删除', 'data' => null]);
        }

        // 检查是否有帖子
        if ($category->topics()->count() > 0) {
            return response()->json(['code' => 1, 'msg' => '该版块下存在帖子，无法删除', 'data' => null]);
        }

        $category->delete();

        return response()->json(['code' => 0, 'msg' => '版块删除成功', 'data' => null]);
    }

    /**
     * 版块列表API（返回JSON，供Layui treeTable使用）
     */
    public function list(Request $request)
    {
        $query = Category::query();

        // 搜索
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('name', 'like', "%{$keyword}%");
        }

        // 状态筛选
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // 全量查询后构建树形结构
        $categories = $query->orderBy('sort', 'asc')->get()->toArray();
        $tree = $this->buildTree($categories);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'data' => $tree,
        ]);
    }

    /**
     * 递归构建树形结构
     */
    protected function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if (($item['parent_id'] ?? 0) == $parentId) {
                $children = $this->buildTree($items, $item['id']);
                if ($children) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        return $tree;
    }

    /**
     * 批量删除版块
     */
    public function batchDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['code' => 1, 'msg' => '请选择要删除的版块', 'data' => null]);
        }

        // 检查是否有子版块或帖子
        $hasChildren = Category::whereIn('parent_id', $ids)->exists();
        if ($hasChildren) {
            return response()->json(['code' => 1, 'msg' => '选中的版块中存在子版块，无法删除', 'data' => null]);
        }

        $hasTopics = \App\Apps\CmsproForum\Models\Topic::whereIn('category_id', $ids)->exists();
        if ($hasTopics) {
            return response()->json(['code' => 1, 'msg' => '选中的版块中存在帖子，无法删除', 'data' => null]);
        }

        Category::whereIn('id', $ids)->delete();

        return response()->json(['code' => 0, 'msg' => '批量删除成功', 'data' => null]);
    }
}
