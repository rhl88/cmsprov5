<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Models\Classification;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class ClassificationApiController extends Controller
{
    /**
     * 根据版块ID获取启用的分类列表（供发帖页动态加载）
     */
    public function list(Request $request)
    {
        $categoryId = $request->input('category_id');

        if (empty($categoryId)) {
            return response()->json(['code' => 1, 'message' => '缺少版块参数', 'data' => []]);
        }

        $classifications = Classification::where('category_id', $categoryId)
            ->where('status', 1)
            ->orderBy('sort', 'asc')
            ->get(['id', 'name']);

        return response()->json([
            'code' => 0,
            'message' => '',
            'data' => $classifications,
        ]);
    }
}
