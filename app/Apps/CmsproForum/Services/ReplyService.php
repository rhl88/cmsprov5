<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\UserBan;
use App\Apps\Points\Services\RuleService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReplyService
{
    protected $ruleService;

    /**
     * RuleService 为可选依赖，Points 应用未安装时为 null，积分功能不可用但不影响论坛主流程
     */
    public function __construct(?RuleService $ruleService = null)
    {
        $this->ruleService = $ruleService;
    }
    /**
     * 获取指定回复的子回复（楼中楼）分页数据
     */
    public function getChildren(int $parentId, int $perPage): array
    {
        $paginator = Reply::with(['user', 'parent.user'])
            ->where('parent_id', $parentId)
            ->where('status', 1)
            ->orderBy('create_time', 'asc')
            ->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 获取帖子回复列表（含楼中楼）
     */
    public function getReplies(int $topicId, int $perPage): array
    {
        // 仅查询直接回复（parent_id=0），子回复通过 children 关联加载
        $query = Reply::with(['user', 'children.user'])
            ->where('topic_id', $topicId)
            ->where('parent_id', 0)
            ->where('status', 1)
            ->orderBy('create_time', 'asc');

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 创建回复，处理敏感词、审核状态、更新帖子回复计数和最后回复信息、IP归属地记录
     */
    public function createReply(int $userId, int $topicId, array $data): array
    {
        // 检查用户是否被禁言
        if (UserBan::isUserBanned($userId)) {
            return ApiResponse::error(40301, '您已被禁言，无法回复');
        }

        // 防灌水检查
        $floodCheck = $this->checkFlood($userId);
        if ($floodCheck !== null) {
            return $floodCheck;
        }

        $topic = Topic::find($topicId);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        if ($topic->is_closed) {
            return ApiResponse::error(40001, '帖子已关闭，无法回复');
        }

        // 敏感词过滤
        $data['content'] = $this->filterBannedWords($data['content']);

        // 判断是否需要审核
        $needReview = $this->getConfigValue('reply_review', false);
        $status = $needReview ? 0 : 1;

        // 解析IP归属地
        $ipData = $this->resolveIpLocation($data['ip'] ?? '');

        $reply = DB::transaction(function () use ($userId, $topicId, $data, $status, $topic, $ipData) {
            $reply = Reply::create([
                'topic_id' => $topicId,
                'user_id' => $userId,
                'parent_id' => $data['parent_id'] ?? 0,
                'content' => $data['content'],
                'status' => $status,
                'ip_address' => $ipData['ip_address'],
                'ip_province' => $ipData['ip_province'],
                'ip_city' => $ipData['ip_city'],
                'ip_isp' => $ipData['ip_isp'],
            ]);

            // 更新帖子回复计数和最后回复信息
            $topic->increment('reply_count');
            $topic->update([
                'last_reply_time' => now(),
                'last_reply_user_id' => $userId,
            ]);

            // 更新版块回复计数
            if ($topic->category_id) {
                \App\Apps\CmsproForum\Models\Category::where('id', $topic->category_id)->increment('reply_count');
            }

            return $reply;
        });

        $reply->load(['user', 'children.user']);

        // 触发积分规则：回帖奖励
        $this->triggerPointsRule('cmspro.forum.reply.create', $userId, (string) $reply->id);

        // 检查自动勋章
        try {
            app(\App\Apps\CmsproForum\Services\BadgeService::class)->checkAndAward($userId);
        } catch (\Throwable $e) {
            // 勋章检查失败不影响主流程
        }

        // 触发 Hook 事件，供其他应用监听（如通知、消息推送）
        try {
            app(\App\Services\HookManager::class)->doAction('forum.reply.posted', $reply);
        } catch (\Throwable $e) {
            // Hook 不可用时不影响主流程
        }

        return ApiResponse::success($reply, $needReview ? '回复已提交，等待审核' : '回复成功');
    }

    /**
     * 更新回复（仅作者）
     */
    public function updateReply(int $replyId, int $userId, array $data): array
    {
        $reply = Reply::find($replyId);

        if (!$reply) {
            return ApiResponse::error(40401, '回复不存在');
        }

        if ($reply->user_id !== $userId) {
            return ApiResponse::error(40301, '无权编辑此回复');
        }

        // 敏感词过滤
        if (isset($data['content'])) {
            $data['content'] = $this->filterBannedWords($data['content']);
        }

        $reply->update([
            'content' => $data['content'] ?? $reply->content,
        ]);

        $reply->load('user');

        return ApiResponse::success($reply, '更新成功');
    }

    /**
     * 删除回复，校验操作者权限（作者本人或论坛管理员），更新帖子回复计数
     */
    public function deleteReply(int $replyId, int $operatorId): array
    {
        $reply = Reply::find($replyId);

        if (!$reply) {
            return ApiResponse::error(40401, '回复不存在');
        }

        // 权限校验：仅作者本人或论坛管理员可删除
        $isOwner = $reply->user_id === $operatorId;
        $isAdmin = app(ForumAdminService::class)->isForumAdmin($operatorId);
        if (!$isOwner && !$isAdmin) {
            return ApiResponse::error(40301, '无权删除该回复');
        }

        DB::transaction(function () use ($reply) {
            $topicId = $reply->topic_id;

            // 删除子回复
            Reply::where('parent_id', $reply->id)->delete();

            // 删除回复本身
            $reply->delete();

            // 更新帖子回复计数
            $actualCount = Reply::where('topic_id', $topicId)->where('status', 1)->count();
            Topic::where('id', $topicId)->update(['reply_count' => $actualCount]);
        });

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 采纳最佳回复（仅帖子作者），设置 is_best=1
     */
    public function acceptBestReply(int $topicId, int $replyId, int $userId): array
    {
        $topic = Topic::find($topicId);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        if ($topic->user_id !== $userId) {
            return ApiResponse::error(40301, '仅帖子作者可采纳最佳回复');
        }

        $reply = Reply::where('id', $replyId)->where('topic_id', $topicId)->first();

        if (!$reply) {
            return ApiResponse::error(40401, '回复不存在');
        }

        DB::transaction(function () use ($topicId, $reply) {
            // 取消该帖子下所有回复的最佳标记
            Reply::where('topic_id', $topicId)->update(['is_best' => 0]);

            // 设置当前回复为最佳
            $reply->update(['is_best' => 1]);
        });

        return ApiResponse::success($reply->load('user'), '采纳成功');
    }

    /**
     * 审核回复（status: 1-通过 2-隐藏）
     */
    public function auditReply(int $replyId, int $status): array
    {
        $reply = Reply::find($replyId);

        if (!$reply) {
            return ApiResponse::error(40401, '回复不存在');
        }

        if (!in_array($status, [1, 2])) {
            return ApiResponse::error(40001, '无效的审核状态');
        }

        $reply->update(['status' => $status]);

        // 审核通过时更新帖子回复计数
        if ($status === 1) {
            $actualCount = Reply::where('topic_id', $reply->topic_id)->where('status', 1)->count();
            Topic::where('id', $reply->topic_id)->update(['reply_count' => $actualCount]);
        }

        // 审核隐藏时也需要更新帖子回复计数
        if ($status == 2) {
            $actualCount = Reply::where('topic_id', $reply->topic_id)
                ->where('status', 1)
                ->count();
            Topic::where('id', $reply->topic_id)->update(['reply_count' => $actualCount]);
        }

        $statusNames = [1 => '审核通过', 2 => '已隐藏'];

        return ApiResponse::success($reply, $statusNames[$status]);
    }

    /**
     * 解析IP归属地，返回结构化数组
     * IpLocationService 未安装时仅记录IP地址，归属地字段为空
     */
    private function resolveIpLocation(string $ip): array
    {
        $result = [
            'ip_address' => $ip,
            'ip_province' => '',
            'ip_city' => '',
            'ip_isp' => '',
        ];

        if (empty($ip)) {
            return $result;
        }

        try {
            $service = app(\App\Apps\CmsproIplocation\Services\IpLocationService::class);
            if ($service && $service->isConfigured()) {
                $location = $service->searchToArray($ip);
                $result['ip_province'] = $location['province'] ?? '';
                $result['ip_city'] = $location['city'] ?? '';
                $result['ip_isp'] = $location['isp'] ?? '';
            }
        } catch (\Throwable $e) {
            // IP归属地服务不可用时降级为仅记录IP
        }

        return $result;
    }

    /**
     * 敏感词过滤，替换为 ***
     */
    private function filterBannedWords(string $content): string
    {
        $bannedWordsStr = $this->getConfigValue('banned_words', '');

        if (empty($bannedWordsStr)) {
            return $content;
        }

        $bannedWords = array_filter(array_map('trim', explode("\n", $bannedWordsStr)));

        foreach ($bannedWords as $word) {
            if ($word !== '') {
                $content = str_replace($word, '***', $content);
            }
        }

        return $content;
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

    /**
     * 触发积分规则（安全调用，规则不存在或积分应用未安装时不影响主流程）
     */
    private function triggerPointsRule(string $event, int $userId, string $sourceId = ''): void
    {
        // 积分服务不可用时跳过
        if (!$this->ruleService) {
            return;
        }

        // 检查论坛是否开启积分功能
        $pointsEnabled = $this->getConfigValue('points_enabled', true);
        if (!$pointsEnabled) {
            return;
        }

        try {
            $this->ruleService->triggerEvent($event, $userId, $sourceId);
        } catch (\Throwable $e) {
            Log::warning('论坛积分规则触发异常', [
                'event' => $event,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * 防灌水检查：最小操作间隔 + 每小时最大操作数
     * 返回 null 表示通过，返回 array 表示被拦截
     */
    private function checkFlood(int $userId): ?array
    {
        $floodInterval = min((int) forum_config('flood_interval', 30), 300);
        $floodMaxPerHour = (int) forum_config('flood_max_per_hour', 10);

        // 检查最小间隔
        if ($floodInterval > 0) {
            $lastReply = Reply::where('user_id', $userId)
                ->orderBy('create_time', 'desc')
                ->first();
            if ($lastReply) {
                $lastTime = $lastReply->getRawOriginal('create_time');
                $secondsSinceLast = now()->diffInSeconds($lastTime);
                if ($secondsSinceLast < $floodInterval) {
                    $waitSeconds = max(0, $floodInterval - (int) $secondsSinceLast);
                    return ApiResponse::error(42901, '操作过于频繁，请' . $waitSeconds . '秒后再试');
                }
            }
        }

        // 检查每小时最大数
        if ($floodMaxPerHour > 0) {
            $hourAgo = now()->subHour();
            $recentCount = Reply::where('user_id', $userId)
                ->where('create_time', '>=', $hourAgo)
                ->count();
            if ($recentCount >= $floodMaxPerHour) {
                return ApiResponse::error(42902, '您本小时的回复数已达上限');
            }
        }

        return null;
    }
}
