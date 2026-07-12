<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Badge;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\UserBadge;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    /**
     * 检查并授予自动勋章，遍历所有 auto 类型勋章，根据 condition 判断
     */
    public function checkAndAward(int $userId): array
    {
        $autoBadges = Badge::where('type', 'auto')->get();
        $awarded = [];

        foreach ($autoBadges as $badge) {
            // 跳过已获得的勋章
            if (UserBadge::where('user_id', $userId)->where('badge_id', $badge->id)->exists()) {
                continue;
            }

            // 检查是否满足条件
            if ($this->checkCondition($badge->condition, $userId)) {
                UserBadge::create([
                    'user_id' => $userId,
                    'badge_id' => $badge->id,
                ]);
                $awarded[] = $badge->name;
            }
        }

        return ApiResponse::success([
            'awarded_count' => count($awarded),
            'awarded_badges' => $awarded,
        ]);
    }

    /**
     * 手动颁发勋章
     */
    public function grantBadge(int $userId, int $badgeId): array
    {
        $badge = Badge::find($badgeId);

        if (!$badge) {
            return ApiResponse::error(40401, '勋章不存在');
        }

        $user = User::find($userId);
        if (!$user) {
            return ApiResponse::error(40401, '用户不存在');
        }

        if (UserBadge::where('user_id', $userId)->where('badge_id', $badgeId)->exists()) {
            return ApiResponse::error(40001, '该用户已拥有此勋章');
        }

        UserBadge::create([
            'user_id' => $userId,
            'badge_id' => $badgeId,
        ]);

        return ApiResponse::success(null, '勋章颁发成功');
    }

    /**
     * 撤销勋章
     */
    public function revokeBadge(int $userId, int $badgeId): array
    {
        $userBadge = UserBadge::where('user_id', $userId)->where('badge_id', $badgeId)->first();

        if (!$userBadge) {
            return ApiResponse::error(40401, '用户未拥有此勋章');
        }

        $userBadge->delete();

        return ApiResponse::success(null, '勋章已撤销');
    }

    /**
     * 获取用户所有勋章
     */
    public function getUserBadges(int $userId): array
    {
        $badges = UserBadge::with('badge')
            ->where('user_id', $userId)
            ->get();

        return ApiResponse::success($badges);
    }

    /**
     * 根据条件标识检查是否满足
     * 条件包括：register(始终true)、topic_count_10、best_reply_5、
     * like_count_50、category_topic_20、essence_count_3、register_days_365
     */
    public function checkCondition(string $condition, int $userId): bool
    {
        return match ($condition) {
            'register' => true,
            'topic_count_10' => $this->checkTopicCount($userId, 10),
            'best_reply_5' => $this->checkBestReplyCount($userId, 5),
            'like_count_50' => $this->checkLikeCount($userId, 50),
            'category_topic_20' => $this->checkCategoryTopicCount($userId, 20),
            'essence_count_3' => $this->checkEssenceCount($userId, 3),
            'register_days_365' => $this->checkRegisterDays($userId, 365),
            default => false,
        };
    }

    /**
     * 检查用户发帖数是否达到阈值
     */
    private function checkTopicCount(int $userId, int $threshold): bool
    {
        return Topic::where('user_id', $userId)->where('status', 1)->count() >= $threshold;
    }

    /**
     * 检查用户最佳回复数是否达到阈值
     */
    private function checkBestReplyCount(int $userId, int $threshold): bool
    {
        return \App\Apps\CmsproForum\Models\Reply::where('user_id', $userId)
            ->where('is_best', 1)
            ->where('status', 1)
            ->count() >= $threshold;
    }

    /**
     * 检查用户获赞总数是否达到阈值
     */
    private function checkLikeCount(int $userId, int $threshold): bool
    {
        // 帖子获赞数
        $topicLikes = Topic::where('user_id', $userId)->sum('like_count');
        // 回复获赞数
        $replyLikes = \App\Apps\CmsproForum\Models\Reply::where('user_id', $userId)->sum('like_count');

        return ($topicLikes + $replyLikes) >= $threshold;
    }

    /**
     * 检查用户在某个版块发帖数是否达到阈值（任一版块满足即可）
     */
    private function checkCategoryTopicCount(int $userId, int $threshold): bool
    {
        return Topic::where('user_id', $userId)
            ->where('status', 1)
            ->groupBy('category_id')
            ->havingRaw('COUNT(*) >= ?', [$threshold])
            ->exists();
    }

    /**
     * 检查用户精华帖数是否达到阈值
     */
    private function checkEssenceCount(int $userId, int $threshold): bool
    {
        return Topic::where('user_id', $userId)
            ->where('is_essence', 1)
            ->where('status', 1)
            ->count() >= $threshold;
    }

    /**
     * 检查用户注册天数是否达到阈值
     */
    private function checkRegisterDays(int $userId, int $threshold): bool
    {
        $user = User::find($userId);

        if (!$user || !$user->create_time) {
            return false;
        }

        return $user->create_time->diffInDays(now()) >= $threshold;
    }
}
