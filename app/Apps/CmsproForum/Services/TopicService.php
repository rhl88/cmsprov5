<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Tag;
use App\Apps\CmsproForum\Models\Topic;
use App\Apps\CmsproForum\Models\TopicTag;
use App\Apps\CmsproForum\Models\UserBan;
use App\Apps\CmsproForum\Services\ForumAdminService;
use App\Apps\Points\Services\RuleService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TopicService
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
     * 获取帖子列表，支持按版块/标签/排序筛选
     */
    public function getTopics(array $filters, int $perPage): array
    {
        $query = Topic::with(['user', 'category', 'tags']);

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

        // 仅显示已发布且未隐藏的帖子
        $query->where('status', 1)->where('is_hidden', 0);

        // 排序方式
        $sort = $filters['sort'] ?? 'latest';
        switch ($sort) {
            case 'hot':
                $query->orderBy('reply_count', 'desc')->orderBy('view_count', 'desc');
                break;
            case 'essence':
                $query->where('is_essence', 1)->orderBy('create_time', 'desc');
                break;
            default:
                // 置顶帖子优先，然后按最后回复时间倒序（无回复时回退到发帖时间）
                $query->orderBy('is_top', 'desc')->orderByRaw('COALESCE(last_reply_time, create_time) desc')->orderBy('create_time', 'desc');
                break;
        }

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 获取帖子详情，含作者、版块、标签、回复
     */
    public function getTopic(int $id): array
    {
        $topic = Topic::with(['user', 'category', 'tags', 'lastReplyUser'])->find($id);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        // 回复分页加载（避免大帖全量加载导致内存爆炸）
        $replies = $topic->replies()
            ->with(['user', 'children.user'])
            ->where('parent_id', 0)
            ->where('status', 1)
            ->orderBy('create_time', 'asc')
            ->paginate(forum_config('replies_per_page', 15));

        $topic->setRelation('replies', $replies);

        return ApiResponse::success($topic);
    }

    /**
     * 创建帖子，处理敏感词过滤、标签关联、审核状态、版块计数更新、IP归属地记录
     */
    public function createTopic(int $userId, array $data): array
    {
        // 检查用户是否被禁言
        if (UserBan::isUserBanned($userId)) {
            return ApiResponse::error(40301, '您已被禁言，无法发帖');
        }

        // 防灌水检查
        $floodCheck = $this->checkFlood($userId);
        if ($floodCheck !== null) {
            return $floodCheck;
        }

        // 敏感词过滤
        $data['title'] = $this->filterBannedWords($data['title']);
        $data['content'] = $this->filterBannedWords($data['content']);

        // 判断是否需要审核
        $needReview = $this->getConfigValue('topic_review', false);
        $status = $needReview ? 0 : 1;

        // 解析IP归属地
        $ipData = $this->resolveIpLocation($data['ip'] ?? '');

        $topic = DB::transaction(function () use ($userId, $data, $status, $ipData) {
            $topic = Topic::create([
                'category_id' => $data['category_id'],
                'classification_id' => $data['classification_id'] ?? null,
                'user_id' => $userId,
                'title' => $data['title'],
                'content' => $data['content'],
                'reward_points' => $data['reward_points'] ?? 0,
                'status' => $status,
                'ip_address' => $ipData['ip_address'],
                'ip_province' => $ipData['ip_province'],
                'ip_city' => $ipData['ip_city'],
                'ip_isp' => $ipData['ip_isp'],
            ]);

            // 关联标签（支持 tag_names 自动创建）
            if (!empty($data['tag_names'])) {
                $tagIds = $this->resolveTagIds($data['tag_names']);
                $this->syncTags($topic->id, $tagIds);
            }

            // 更新版块帖子计数
            Category::where('id', $data['category_id'])->increment('topic_count');

            return $topic;
        });

        $topic->load(['user', 'category', 'tags']);

        // 触发积分规则：发帖奖励
        $this->triggerPointsRule('cmspro.forum.topic.create', $userId, (string) $topic->id);

        // 检查自动勋章
        try {
            app(\App\Apps\CmsproForum\Services\BadgeService::class)->checkAndAward($userId);
        } catch (\Throwable $e) {
            // 勋章检查失败不影响主流程
        }

        // 触发 Hook 事件，供其他应用监听（如通知、消息推送）
        try {
            app(\App\Services\HookManager::class)->doAction('forum.topic.created', $topic);
        } catch (\Throwable $e) {
            // Hook 不可用时不影响主流程
        }

        return ApiResponse::success($topic, $needReview ? '帖子已提交，等待审核' : '发布成功');
    }

    /**
     * 更新帖子（作者或管理员可编辑），处理敏感词和标签
     */
    public function updateTopic(int $topicId, int $userId, array $data, bool $skipAuth = false): array
    {
        $topic = Topic::find($topicId);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        // 权限校验（后台管理员调用时跳过）
        if (!$skipAuth) {
            $isOwner = ($topic->user_id === $userId);
            $isAdmin = false;
            if (!$isOwner) {
                $adminService = new ForumAdminService();
                $isAdmin = $adminService->isForumAdmin($userId);
            }
            if (!$isOwner && !$isAdmin) {
                return ApiResponse::error(40301, '无权编辑此帖子');
            }
        }

        // 敏感词过滤
        if (isset($data['title'])) {
            $data['title'] = $this->filterBannedWords($data['title']);
        }
        if (isset($data['content'])) {
            $data['content'] = $this->filterBannedWords($data['content']);
        }

        DB::transaction(function () use ($topic, $data) {
            // 版块变更时更新新旧版块帖子计数
            if (isset($data['category_id']) && $data['category_id'] != $topic->category_id) {
                $oldCategoryId = $topic->category_id;
                Category::where('id', $oldCategoryId)->where('topic_count', '>', 0)->decrement('topic_count');
                Category::where('id', $data['category_id'])->increment('topic_count');
            }

            $updateData = [];
            $fields = ['title', 'content', 'category_id', 'classification_id', 'reward_points'];
            foreach ($fields as $field) {
                if (array_key_exists($field, $data)) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (!empty($updateData)) {
                $topic->update($updateData);
            }

            // 更新标签关联（支持 tag_names 自动创建）
            if (isset($data['tag_names'])) {
                $tagIds = $this->resolveTagIds($data['tag_names']);
                $this->syncTags($topic->id, $tagIds);
            }
        });

        $topic->load(['user', 'category', 'tags']);

        return ApiResponse::success($topic, '更新成功');
    }

    /**
     * 删除帖子，更新版块计数
     */
    public function deleteTopic(int $topicId, int $userId = 0): array
    {
        $topic = Topic::find($topicId);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        DB::transaction(function () use ($topic) {
            $categoryId = $topic->category_id;

            // 删除帖子下的所有回复
            \App\Apps\CmsproForum\Models\Reply::where('topic_id', $topic->id)->delete();

            // 删除帖子关联的标签
            TopicTag::where('topic_id', $topic->id)->delete();

            // 删除帖子
            $topic->delete();

            // 更新版块帖子计数
            Category::where('id', $categoryId)->decrement('topic_count');
        });

        // 触发积分规则：删帖扣分
        if ($userId > 0) {
            $this->triggerPointsRule('cmspro.forum.topic.delete', $userId, (string) $topicId);
        }

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 浏览数+1
     */
    public function incrementViewCount(int $topicId): array
    {
        Topic::where('id', $topicId)->increment('view_count');

        return ApiResponse::success(null, '记录成功');
    }

    /**
     * 置顶/取消置顶（level: 0-取消 1-版块置顶 2-全局置顶）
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

        // 触发积分规则：加精奖励（仅加精时触发，取消加精不扣分）
        if ($newVal === 1) {
            $this->triggerPointsRule('cmspro.forum.topic.essence', $topic->user_id, (string) $topicId);
        }

        return ApiResponse::success($topic, $newVal ? '加精成功' : '取消加精成功');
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
     * 审核帖子（status: 1-通过 2-隐藏）
     */
    public function auditTopic(int $topicId, int $status): array
    {
        $topic = Topic::find($topicId);

        if (!$topic) {
            return ApiResponse::error(40401, '帖子不存在');
        }

        if (!in_array($status, [1, 2])) {
            return ApiResponse::error(40001, '无效的审核状态');
        }

        $topic->update(['status' => $status]);

        // 更新版块帖子计数
        if ($status == 1) {
            // 审核通过，版块帖子数+1
            Category::where('id', $topic->category_id)->increment('topic_count');
        } elseif ($status == 2) {
            // 审核隐藏，版块帖子数-1
            Category::where('id', $topic->category_id)->where('topic_count', '>', 0)->decrement('topic_count');
        }

        $statusNames = [1 => '审核通过', 2 => '已隐藏'];

        return ApiResponse::success($topic, $statusNames[$status]);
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
    public function filterBannedWords(string $content): string
    {
        $bannedWordsStr = $this->getConfigValue('banned_words', '');

        if (empty($bannedWordsStr)) {
            return $content;
        }

        // 每行一个敏感词
        $bannedWords = array_filter(array_map('trim', explode("\n", $bannedWordsStr)));

        foreach ($bannedWords as $word) {
            if ($word !== '') {
                $content = str_replace($word, '***', $content);
            }
        }

        return $content;
    }

    /**
     * 将逗号分隔的标签名解析为标签ID数组，不存在的标签自动创建
     */
    private function resolveTagIds(string $tagNames): array
    {
        $names = array_filter(array_map('trim', explode(',', $tagNames)));
        $names = array_unique($names);
        $tagIds = [];

        foreach ($names as $name) {
            $tag = Tag::where('name', $name)->first();
            if ($tag) {
                $tagIds[] = $tag->id;
                continue;
            }

            $slug = \Illuminate\Support\Str::slug($name);
            if (empty($slug)) {
                $slug = 'tag-' . substr(md5($name), 0, 8);
            } else {
                // 确保 slug 唯一，冲突时追加序号
                $originalSlug = $slug;
                $counter = 1;
                while (Tag::where('slug', $slug)->exists()) {
                    $slug = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            $tag = Tag::create([
                'name' => $name,
                'slug' => $slug,
                'topic_count' => 0,
            ]);
            $tagIds[] = $tag->id;
        }

        return $tagIds;
    }

    private function syncTags(int $topicId, array $tagIds): void
    {
        // 减少被移除标签的 topic_count
        $oldTagIds = TopicTag::where('topic_id', $topicId)->pluck('tag_id')->toArray();
        $removedTagIds = array_diff($oldTagIds, $tagIds);
        foreach ($removedTagIds as $removedTagId) {
            Tag::where('id', $removedTagId)->where('topic_count', '>', 0)->decrement('topic_count');
        }

        // 先删除旧的关联
        TopicTag::where('topic_id', $topicId)->delete();

        // 创建新的关联
        $insertData = [];
        foreach ($tagIds as $tagId) {
            $insertData[] = ['topic_id' => $topicId, 'tag_id' => $tagId];
        }

        if (!empty($insertData)) {
            TopicTag::insert($insertData);
        }

        // 更新标签的帖子计数
        foreach ($tagIds as $tagId) {
            Tag::where('id', $tagId)->update([
                'topic_count' => TopicTag::where('tag_id', $tagId)->count(),
            ]);
        }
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

        // 布尔类型配置特殊处理
        if (in_array($item->type, ['switch', 'boolean'])) {
            return in_array($item->value, ['1', 1, true, 'true'], true);
        }

        // 数字类型配置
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
            $result = $this->ruleService->triggerEvent($event, $userId, $sourceId);
            if (!$result['success']) {
                Log::info('论坛积分规则触发未生效', [
                    'event' => $event,
                    'user_id' => $userId,
                    'reason' => $result['message'],
                ]);
            }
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

        if ($floodInterval > 0) {
            $lastTopic = Topic::where('user_id', $userId)
                ->orderBy('create_time', 'desc')
                ->first();
            if ($lastTopic) {
                $lastTime = $lastTopic->getRawOriginal('create_time');
                $secondsSinceLast = now()->diffInSeconds($lastTime);
                if ($secondsSinceLast < $floodInterval) {
                    $waitSeconds = max(0, $floodInterval - (int) $secondsSinceLast);
                    return ApiResponse::error(42901, '操作过于频繁，请' . $waitSeconds . '秒后再试');
                }
            }
        }

        if ($floodMaxPerHour > 0) {
            $hourAgo = now()->subHour();
            $recentCount = Topic::where('user_id', $userId)
                ->where('create_time', '>=', $hourAgo)
                ->count();
            if ($recentCount >= $floodMaxPerHour) {
                return ApiResponse::error(42902, '您本小时的发帖数已达上限');
            }
        }

        return null;
    }
}
