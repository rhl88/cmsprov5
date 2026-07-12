<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use App\Apps\CmsproForum\Models\Follow;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\UserBan;
use App\Apps\CmsproForum\Models\UserBadge;
use App\Apps\CmsproForum\Services\BadgeService;
use App\Apps\CmsproForum\Services\ForumAdminService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class UserController extends Controller
{
    /**
     * 用户主页：含帖子/回复/勋章
     */
    public function show($id)
    {
        $perPage = forum_config('topics_per_page', 20);

        $user = User::findOrFail($id);

        // 用户帖子
        $topics = Topic::with(['category', 'tags'])
            ->where('user_id', $id)
            ->where('status', 1)
            ->where('is_hidden', 0)
            ->orderBy('create_time', 'desc')
            ->paginate($perPage, ['*'], 'topic_page');

        // 用户回复数
        $replyCount = \App\Apps\CmsproForum\Models\Reply::where('user_id', $id)
            ->where('status', 1)
            ->count();

        // 用户勋章
        $badgeService = new BadgeService();
        $badgesResult = $badgeService->getUserBadges($id);
        $badges = $badgesResult['code'] === 0 ? $badgesResult['data'] : [];

        // 用户获赞总数
        $topicLikeCount = Topic::where('user_id', $id)->sum('like_count');
        $replyLikeCount = \App\Apps\CmsproForum\Models\Reply::where('user_id', $id)->sum('like_count');
        $totalLikeCount = $topicLikeCount + $replyLikeCount;

        // 当前用户是否为管理员
        $isForumAdmin = false;
        $isBanned = false;
        $banInfo = null;
        if (Auth::check()) {
            $adminService = new ForumAdminService();
            $isForumAdmin = $adminService->isForumAdmin(Auth::id());
        }

        // 查看该用户是否被禁言
        $isBanned = UserBan::isUserBanned($id);
        if ($isBanned) {
            $banInfo = UserBan::where('user_id', $id)
                ->where(function ($query) {
                    $query->whereNull('expired_at')
                        ->orWhere('expired_at', '>', now());
                })
                ->first();
        }

        // 当前用户是否已关注该用户
        $isFollowing = false;
        if (Auth::check() && Auth::id() != $user->id) {
            $isFollowing = Follow::where('user_id', Auth::id())
                ->where('followable_id', $user->id)
                ->where('followable_type', 'user')
                ->exists();
        }

        return view('cmspro.forum::Home.user', compact(
            'user',
            'topics',
            'replyCount',
            'badges',
            'totalLikeCount',
            'isForumAdmin',
            'isBanned',
            'banInfo',
            'isFollowing'
        ));
    }
}
