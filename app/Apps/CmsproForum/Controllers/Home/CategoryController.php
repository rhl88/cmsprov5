<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Classification;
use App\Apps\CmsproForum\Models\Follow;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ForumAdminService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class CategoryController extends Controller
{
    /**
     * 版块详情页：获取版块信息和帖子列表
     */
    public function show($slug)
    {
        $perPage = forum_config('topics_per_page', 20);

        $category = Category::where('slug', $slug)
            ->where('status', 1)
            ->firstOrFail();

        // 版块分类列表
        $classifications = Classification::where('category_id', $category->id)
            ->where('status', 1)
            ->orderBy('sort')
            ->get();

        // 当前选中的分类
        $classificationId = request('classification_id');
        if ($classificationId) {
            $classificationId = (int) $classificationId;
        } else {
            $classificationId = null;
        }

        // 当前用户是否为管理员
        $isForumAdmin = false;
        $userId = Auth::id();
        if ($userId) {
            $adminService = new ForumAdminService();
            $isForumAdmin = $adminService->isForumAdmin($userId);
        }

        // 版块置顶帖（is_top=1，不受分类筛选影响）
        $topTopics = Topic::with(['user', 'category', 'tags', 'classification'])
            ->where('category_id', $category->id)
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($q2) use ($userId) {
                    $q2->where('status', 1)
                       ->orWhere('user_id', $userId);
                });
            }, function ($q) {
                $q->where('status', 1);
            })
            ->when(!$isForumAdmin, function ($q) { $q->where('is_hidden', 0); })
            ->where('is_top', 1)
            ->orderBy('create_time', 'desc')
            ->get();

        // 普通帖子列表（分页，支持分类筛选）
        $topicsQuery = Topic::with(['user', 'category', 'tags', 'classification'])
            ->where('category_id', $category->id)
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($q2) use ($userId) {
                    $q2->where('status', 1)
                       ->orWhere('user_id', $userId);
                });
            }, function ($q) {
                $q->where('status', 1);
            })
            ->when(!$isForumAdmin, function ($q) { $q->where('is_hidden', 0); })
            ->where('is_top', 0);

        if ($classificationId) {
            $topicsQuery->where('classification_id', $classificationId);
        }

        $sort = request('sort', 'latest');
        if ($sort === 'hot') {
            $topicsQuery->orderBy('reply_count', 'desc')->orderBy('create_time', 'desc');
        } else {
            $topicsQuery->orderByRaw('COALESCE(last_reply_time, create_time) desc')->orderBy('create_time', 'desc');
        }

        // 普通帖每页数量 = 配置值 - 置顶帖数（确保每页总显示量接近配置值）
        $topCount = $topTopics->count();
        $regularPerPage = max(1, $perPage - $topCount);
        $topics = $topicsQuery->paginate($regularPerPage);

        // 子版块
        $children = Category::where('parent_id', $category->id)
            ->where('status', 1)
            ->orderBy('sort')
            ->get();

        // 当前用户是否已关注该版块
        $isFollowing = false;
        if ($userId) {
            $isFollowing = Follow::where('user_id', $userId)
                ->where('followable_id', $category->id)
                ->where('followable_type', 'category')
                ->exists();
        }

        return view('cmspro.forum::Home.category', compact(
            'category',
            'topTopics',
            'topics',
            'children',
            'classifications',
            'classificationId',
            'sort',
            'isForumAdmin',
            'isFollowing'
        ));
    }
}
