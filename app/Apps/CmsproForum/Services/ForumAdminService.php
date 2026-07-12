<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\TopicTag;
use App\Apps\CmsproForum\Models\UserBan;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ForumAdminService
{
    /**
     * 判断用户是否为前台论坛管理员
     */
    public function isForumAdmin(int $userId): bool
    {
        $user = User::find($userId);
        if (!$user) {
            return false;
        }

        $adminUsernames = $this->getAdminUsernames();
        return in_array($user->username, $adminUsernames);
    }

    /**
     * 获取管理员用户名列表
     */
    public function getAdminUsernames(): array
    {
        $value = $this->getConfigValue('admin_usernames', '');
        if (empty($value)) {
            return [];
        }
        return array_filter(array_map('trim', explode("\n", $value)));
    }

    /**
     * 删除帖子（管理员操作）
     */
    public function adminDeleteTopic(int $topicId): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        DB::transaction(function () use ($topic) {
            $categoryId = $topic->category_id;

            \App\Apps\CmsproForum\Models\Reply::where('topic_id', $topic->id)->delete();
            TopicTag::where('topic_id', $topic->id)->delete();
            $topic->delete();

            Category::where('id', $categoryId)->decrement('topic_count');
        });

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 移动帖子到其他版块
     */
    public function moveTopic(int $topicId, int $targetCategoryId): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        $targetCategory = Category::find($targetCategoryId);
        if (!$targetCategory) {
            return ApiResponse::error(40401, '目标版块不存在');
        }

        if ($topic->category_id === $targetCategoryId) {
            return ApiResponse::error(40001, '帖子已在该版块中');
        }

        DB::transaction(function () use ($topic, $targetCategoryId) {
            $oldCategoryId = $topic->category_id;
            $topic->update(['category_id' => $targetCategoryId]);

            // 更新旧版块帖子计数
            Category::where('id', $oldCategoryId)->where('topic_count', '>', 0)->decrement('topic_count');
            // 更新新版块帖子计数
            Category::where('id', $targetCategoryId)->increment('topic_count');
        });

        $topic->load('category');

        return ApiResponse::success($topic, '移动成功');
    }

    /**
     * 关闭/开启帖子
     */
    public function toggleClose(int $topicId): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        $newVal = $topic->is_closed ? 0 : 1;
        $topic->update(['is_closed' => $newVal]);

        return ApiResponse::success($topic, $newVal ? '帖子已关闭' : '帖子已开启');
    }

    /**
     * 置顶/取消置顶
     */
    public function toggleTop(int $topicId, int $level): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        if (!in_array($level, [0, 1, 2])) {
            return ApiResponse::error(40001, '无效的置顶级别');
        }

        $topic->update(['is_top' => $level]);

        $levelNames = [0 => '取消置顶', 1 => '版块置顶', 2 => '全局置顶'];
        return ApiResponse::success($topic, $levelNames[$level] . '成功');
    }

    /**
     * 加精/取消加精
     */
    public function toggleEssence(int $topicId): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        $newVal = $topic->is_essence ? 0 : 1;
        $topic->update(['is_essence' => $newVal]);

        return ApiResponse::success($topic, $newVal ? '加精成功' : '取消加精成功');
    }

    /**
     * 隐藏/取消隐藏帖子
     */
    public function toggleHidden(int $topicId): array
    {
        $topic = Topic::find($topicId);
        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        $newVal = $topic->is_hidden ? 0 : 1;
        $topic->update(['is_hidden' => $newVal]);

        // 隐藏时减少版块帖子计数，取消隐藏时增加
        if ($newVal) {
            Category::where('id', $topic->category_id)->where('topic_count', '>', 0)->decrement('topic_count');
        } else {
            Category::where('id', $topic->category_id)->increment('topic_count');
        }

        return ApiResponse::success($topic, $newVal ? '帖子已隐藏' : '帖子已取消隐藏');
    }

    /**
     * 禁言用户
     */
    public function banUser(int $userId, int $adminId, string $reason, ?string $expiredAt = null): array
    {
        $user = User::find($userId);
        if (!$user) {
            return ApiResponse::error(40401, '用户不存在');
        }

        // 检查是否已是管理员
        if ($this->isForumAdmin($userId)) {
            return ApiResponse::error(40001, '不能禁言管理员');
        }

        // 检查是否已被禁言
        if (UserBan::isUserBanned($userId)) {
            return ApiResponse::error(40001, '该用户已被禁言');
        }

        UserBan::create([
            'user_id' => $userId,
            'admin_id' => $adminId,
            'reason' => $reason,
            'expired_at' => $expiredAt,
        ]);

        return ApiResponse::success(null, '禁言成功');
    }

    /**
     * 解除禁言
     */
    public function unbanUser(int $userId): array
    {
        $user = User::find($userId);
        if (!$user) {
            return ApiResponse::error(40401, '用户不存在');
        }

        // 将所有有效的禁言记录设置为已过期
        $count = UserBan::where('user_id', $userId)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->update(['expired_at' => now()]);

        if ($count === 0) {
            return ApiResponse::error(40001, '该用户未被禁言');
        }

        return ApiResponse::success(null, '解除禁言成功');
    }

    /**
     * 获取用户禁言信息
     */
    public function getUserBanInfo(int $userId): array
    {
        $ban = UserBan::where('user_id', $userId)
            ->where(function ($query) {
                $query->whereNull('expired_at')
                    ->orWhere('expired_at', '>', now());
            })
            ->first();

        if (!$ban) {
            return ApiResponse::success(null, '用户未被禁言');
        }

        return ApiResponse::success($ban);
    }

    /**
     * 从 ConfigItem 表读取配置值
     */
    private function getConfigValue(string $name, mixed $default = null): mixed
    {
        $item = ConfigItem::where('code', 'app_cmspro_forum_' . $name)->first();

        if (!$item) {
            return $default;
        }

        if (in_array($item->type, ['switch', 'boolean'])) {
            return in_array($item->value, ['1', 1, true, 'true'], true);
        }

        if ($item->type === 'number') {
            return (int) $item->value;
        }

        return $item->value;
    }
}
