<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Models\Tag;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;

class TagApiController extends Controller
{
    /**
     * 搜索标签（供发帖页自动补全）
     */
    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');

        $query = Tag::query();

        if (!empty(trim($keyword))) {
            $query->where('name', 'like', '%' . trim($keyword) . '%');
        }

        $tags = $query->orderBy('topic_count', 'desc')
            ->limit(20)
            ->get(['id', 'name']);

        return response()->json([
            'code' => 0,
            'message' => '',
            'data' => $tags,
        ]);
    }
}
