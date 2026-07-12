<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ShopCategory;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShopCategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = ShopCategory::query();

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderBy('id', 'desc');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'creator_id' => 'nullable|integer',
        ]);

        $category = ShopCategory::create($data);
        return response()->json(ApiResponse::success($category, '创建成功'));
    }

    public function show(int $id)
    {
        $category = ShopCategory::find($id);
        if (!$category) {
            return response()->json(ApiResponse::error(40401, '分类不存在'));
        }
        return response()->json(ApiResponse::success($category));
    }

    public function update(Request $request, int $id)
    {
        $category = ShopCategory::find($id);
        if (!$category) {
            return response()->json(ApiResponse::error(40401, '分类不存在'));
        }

        $data = $request->validate([
            'name'       => 'required|string|max:50',
            'creator_id' => 'nullable|integer',
        ]);

        $category->update($data);
        return response()->json(ApiResponse::success($category, '更新成功'));
    }

    public function destroy(int $id)
    {
        $category = ShopCategory::find($id);
        if (!$category) {
            return response()->json(ApiResponse::error(40401, '分类不存在'));
        }

        if ($category->shopItems()->exists()) {
            return response()->json(ApiResponse::error(40001, '该分类下存在商品，无法删除'));
        }

        $category->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }
}
