<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\ForumStat;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ForumStatService
{
    /**
     * 记录每日统计（当日新帖数、回复数、活跃用户数）
     */
    public function recordDailyStat(): array
    {
        $today = now()->toDateString();

        $topicCount = Topic::whereDate('create_time', $today)->count();
        $replyCount = Reply::whereDate('create_time', $today)->count();

        // 活跃用户：当日发帖或回复的用户去重数
        $activeUserCount = DB::table('app_cmspro_forum_topics')
            ->whereDate('create_time', $today)
            ->select('user_id')
            ->union(
                DB::table('app_cmspro_forum_replies')
                    ->whereDate('create_time', $today)
                    ->select('user_id')
            )
            ->distinct()
            ->count('user_id');

        // 新注册用户数
        $newUserCount = User::whereDate('create_time', $today)->count();

        // 使用 upsert 避免重复记录
        ForumStat::updateOrCreate(
            ['stat_date' => $today],
            [
                'topic_count' => $topicCount,
                'reply_count' => $replyCount,
                'active_user_count' => $activeUserCount,
                'new_user_count' => $newUserCount,
            ]
        );

        return ApiResponse::success(null, '统计记录成功');
    }

    /**
     * 获取最近N天的统计数据
     */
    public function getStats(int $days): array
    {
        $startDate = now()->subDays($days - 1)->toDateString();

        $stats = ForumStat::where('stat_date', '>=', $startDate)
            ->orderBy('stat_date', 'asc')
            ->get();

        return ApiResponse::success($stats);
    }

    /**
     * 获取论坛概览统计（总帖数、总回复数、今日新帖、今日回复、总用户数）
     */
    public function getOverview(): array
    {
        $today = now()->toDateString();

        $totalTopics = Topic::where('status', 1)->count();
        $totalReplies = Reply::where('status', 1)->count();
        $todayTopics = Topic::whereDate('create_time', $today)->count();
        $todayReplies = Reply::whereDate('create_time', $today)->count();
        $totalUsers = User::count();

        return [
            'total_topics' => $totalTopics,
            'total_replies' => $totalReplies,
            'today_topics' => $todayTopics,
            'today_replies' => $todayReplies,
            'total_users' => $totalUsers,
        ];
    }
}
