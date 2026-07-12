<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Services\ForumAdminService;
use App\Apps\CmsproForum\Services\ForumStatService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ForumController extends Controller
{
    /**
     * 论坛首页：最新帖子列表，支持 Tab 排序切换
     */
    public function index(Request $request)
    {
        Carbon::setLocale('zh');

        $perPage = forum_config('topics_per_page', 20);
        $sort = $request->input('sort', 'latest');
        // 允许的排序值
        $allowedSorts = ['latest', 'newest', 'hot'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'latest';
        }

        // 构建排序查询
        $isForumAdmin = false;
        $userId = Auth::id();
        if ($userId) {
            $adminService = new ForumAdminService();
            $isForumAdmin = $adminService->isForumAdmin($userId);
        }

        $query = Topic::with(['user', 'category', 'tags', 'classification', 'lastReplyUser'])
            ->when($userId, function ($q) use ($userId) {
                $q->where(function ($q2) use ($userId) {
                    $q2->where('status', 1)
                       ->orWhere('user_id', $userId);
                });
            }, function ($q) {
                $q->where('status', 1);
            })
            ->when(!$isForumAdmin, function ($q) { $q->where('is_hidden', 0); });

        match ($sort) {
            'newest' => $query->orderBy('create_time', 'desc'),
            'hot' => $query->orderBy('view_count', 'desc')->orderBy('create_time', 'desc'),
            default => $query->orderBy('is_top', 'desc')->orderByRaw('COALESCE(last_reply_time, create_time) desc')->orderBy('create_time', 'desc'),
        };

        $latestTopics = $query->paginate($perPage);

        // 论坛统计概览
        $statService = new ForumStatService();
        $overview = $statService->getOverview();

        return view('cmspro.forum::Home.index', compact(
            'latestTopics',
            'overview',
            'sort',
            'isForumAdmin'
        ));
    }
}
