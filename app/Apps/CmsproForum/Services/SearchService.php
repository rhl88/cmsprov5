<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Topic;
use App\Http\Responses\ApiResponse;

class SearchService
{
    /**
     * 搜索帖子（标题+内容 LIKE），支持按版块/标签筛选
     */
    public function search(string $keyword, array $filters, int $perPage): array
    {
        if (empty(trim($keyword))) {
            return ApiResponse::error(40001, '搜索关键词不能为空');
        }

        // 转义 LIKE 通配符 % _ \，防止用户输入被解释为通配符导致结果失真或全表扫描
        $escapedKeyword = addcslashes($keyword, '%_\\');

        $query = Topic::with(['user', 'category', 'tags'])
            ->where('status', 1)
            ->where('is_hidden', 0);

        // 标题+内容模糊搜索
        $query->where(function ($q) use ($escapedKeyword) {
            $q->where('title', 'like', "%{$escapedKeyword}%")
                ->orWhere('content', 'like', "%{$escapedKeyword}%");
        });

        // 按版块筛选
        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        // 按标签筛选
        if (!empty($filters['tag_id'])) {
            $query->whereHas('tags', function ($q) use ($filters) {
                $q->where('app_cmspro_forum_tags.id', $filters['tag_id']);
            });
        }

        // 按相关度排序：标题匹配优先，然后按回复数和浏览数
        $query->orderByRaw(
            "CASE WHEN title LIKE ? THEN 0 ELSE 1 END, reply_count DESC, view_count DESC",
            ["%{$escapedKeyword}%"]
        );

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }
}
