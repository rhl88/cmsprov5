<?php

namespace App\Apps\CmsproWebsite\Controllers\Api;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Apps\CmsproWebsite\Models\Setting;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class ArticleApiController extends Controller
{
    /**
     * 新闻列表
     */
    public function index(Request $request)
    {
        $newsCategoryIds = Setting::getCategoryIds('news');

        $query = Content::with('category')->where('status', 1);

        // 有关联分类时按分类范围筛选
        if (!empty($newsCategoryIds)) {
            $query->whereIn('category_id', $newsCategoryIds);
        }

        if ($request->filled('category_id')) {
            if (!empty($newsCategoryIds) && !in_array((int) $request->category_id, $newsCategoryIds)) {
                // 不在允许范围内则忽略
            } else {
                $query->where('category_id', $request->category_id);
            }
        }

        $perPage = $request->input('per_page', 10);
        $data = $query->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->paginate($perPage);

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $data]);
    }

    /**
     * 新闻详情
     */
    public function show(int $id)
    {
        $article = Content::with('category')->where('status', 1)->find($id);
        if (!$article) {
            return response()->json(['code' => 50001, 'message' => '文章不存在', 'data' => null]);
        }

        // 增加浏览量
        $article->increment('pv');

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $article]);
    }
}
