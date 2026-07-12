<?php

namespace App\Apps\CmsproWebsite\Controllers\Api;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Apps\CmsproWebsite\Models\Setting;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class ProductApiController extends Controller
{
    /**
     * 产品列表
     */
    public function index(Request $request)
    {
        $productCategoryIds = Setting::getCategoryIds('product');

        $query = Content::with('category')->where('status', 1);

        // 有关联分类时按分类范围筛选
        if (!empty($productCategoryIds)) {
            $query->whereIn('category_id', $productCategoryIds);
        }

        if ($request->filled('category_id')) {
            if (!empty($productCategoryIds) && !in_array((int) $request->category_id, $productCategoryIds)) {
                // 不在允许范围内则忽略
            } else {
                $query->where('category_id', $request->category_id);
            }
        }

        $perPage = $request->input('per_page', 12);
        $data = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $data]);
    }

    /**
     * 产品详情
     */
    public function show(int $id)
    {
        $product = Content::with('category')->where('status', 1)->find($id);
        if (!$product) {
            return response()->json(['code' => 50001, 'message' => '产品不存在', 'data' => null]);
        }
        return response()->json(['code' => 0, 'message' => 'success', 'data' => $product]);
    }
}
