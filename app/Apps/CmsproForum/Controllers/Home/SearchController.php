<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SearchController extends Controller
{
    /**
     * 搜索页面
     */
    public function search(Request $request)
    {
        $keyword = $request->input('keyword', '');
        $categoryId = $request->input('category_id');
        $tagId = $request->input('tag_id');
        $perPage = forum_config('topics_per_page', 20);

        $results = null;
        $hasFilter = !empty(trim($keyword)) || !empty($tagId) || !empty($categoryId);

        if ($hasFilter) {
            $query = \App\Apps\CmsproForum\Models\Topic::with(['user', 'category', 'tags'])
                ->where('status', 1)
                ->where('is_hidden', 0);

            // 标题+内容模糊搜索
            if (!empty(trim($keyword))) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('title', 'like', "%{$keyword}%")
                        ->orWhere('content', 'like', "%{$keyword}%");
                });
            }

            // 按版块筛选
            if (!empty($categoryId)) {
                $query->where('category_id', $categoryId);
            }

            // 按标签筛选
            if (!empty($tagId)) {
                $query->whereHas('tags', function ($q) use ($tagId) {
                    $q->where('app_cmspro_forum_tags.id', $tagId);
                });
            }

            // 排序
            if (!empty(trim($keyword))) {
                // 按相关度排序：标题匹配优先
                $query->orderByRaw(
                    "CASE WHEN title LIKE ? THEN 0 ELSE 1 END, reply_count DESC, view_count DESC",
                    ["%{$keyword}%"]
                );
            } else {
                $query->orderBy('create_time', 'desc');
            }

            $results = $query->paginate($perPage);
        }

        // 版块列表（筛选用）
        $categories = Category::where('status', 1)
            ->where('parent_id', 0)
            ->with(['children' => function ($query) {
                $query->where('status', 1)->orderBy('sort');
            }])
            ->orderBy('sort')
            ->get();

        // 热门标签
        $hotTags = Tag::orderBy('topic_count', 'desc')->limit(20)->get();

        // 当前筛选的标签名
        $tagName = null;
        if ($tagId) {
            $tag = Tag::find($tagId);
            $tagName = $tag ? $tag->name : null;
        }

        return view('cmspro.forum::Home.search', compact(
            'keyword',
            'results',
            'categories',
            'hotTags',
            'categoryId',
            'tagId',
            'tagName'
        ));
    }
}
