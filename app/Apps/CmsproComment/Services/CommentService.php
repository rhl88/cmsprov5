<?php

namespace App\Apps\CmsproComment\Services;

use App\Apps\CmsproComment\Models\Comment;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use App\Services\HookManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommentService
{
    /**
     * 查询评论列表（分页）
     */
    public function getComments(array $params): array
    {
        $query = Comment::with(['user', 'children.user']);

        if (!empty($params['target_type'])) {
            $query->where('target_type', $params['target_type']);
        }
        if (!empty($params['target_id'])) {
            $query->where('target_id', $params['target_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['user_id'])) {
            $query->where('user_id', $params['user_id']);
        }
        if (!empty($params['keyword'])) {
            $query->where('content', 'like', '%' . $params['keyword'] . '%');
        }

        $perPage = $params['per_page'] ?? $this->getConfigValue('per_page', 20);

        $paginator = $query->orderBy('is_top', 'desc')
            ->orderBy('create_time', 'desc')
            ->paginate((int) $perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 查询单条评论详情
     */
    public function getComment(int $id): array
    {
        $comment = Comment::with(['user', 'children.user'])->find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        return ApiResponse::success($comment);
    }

    /**
     * 按目标对象查询评论（前端展示用，仅已通过的评论）
     */
    public function getCommentsByTarget(string $targetType, int $targetId, array $params = []): array
    {
        $perPage = $params['per_page'] ?? $this->getConfigValue('per_page', 20);
        $maxDepth = (int) $this->getConfigValue('max_depth', 3);

        // 递归构建关联加载，支持多级嵌套
        $relations = $this->buildNestedRelations($maxDepth);

        // 查询顶级评论
        $query = Comment::with($relations)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('parent_id', 0)
            ->where('status', 1);

        $paginator = $query->orderBy('is_top', 'desc')
            ->orderBy('create_time', 'desc')
            ->paginate((int) $perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 创建评论
     */
    public function createComment(array $data): array
    {
        // 频率限制检查
        $intervalResult = $this->checkCommentInterval($data);
        if ($intervalResult !== true) {
            return ApiResponse::error(42901, $intervalResult);
        }

        // 敏感词过滤
        $data['content'] = $this->filterSensitiveWords($data['content']);

        // 审核状态判断
        $needReview = $this->getConfigValue('need_review', true);
        $status = $needReview ? 0 : 1;

        // 触发 before_create 钩子
        try {
            $hookManager = app(HookManager::class);
            $data = $hookManager->applyFilter('comment.before_create', $data);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        $comment = DB::transaction(function () use ($data, $status) {
            $comment = Comment::create([
                'target_type' => $data['target_type'],
                'target_id' => $data['target_id'],
                'user_id' => $data['user_id'] ?? null,
                'nickname' => $data['nickname'] ?? null,
                'email' => $data['email'] ?? null,
                'website' => $data['website'] ?? null,
                'content' => $data['content'],
                'parent_id' => $data['parent_id'] ?? 0,
                'reply_to_user_id' => $data['reply_to_user_id'] ?? null,
                'ip' => $data['ip'] ?? null,
                'status' => $status,
            ]);

            // 更新父评论回复数
            if ($comment->parent_id > 0) {
                Comment::where('id', $comment->parent_id)->increment('reply_count');
            }

            return $comment;
        });

        $comment->load(['user', 'children.user']);

        // 触发 after_create 钩子
        try {
            $hookManager = app(HookManager::class);
            $hookManager->doAction('comment.after_create', $comment);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        return ApiResponse::success($comment, $needReview ? '评论已提交，等待审核' : '评论成功');
    }

    /**
     * 更新评论
     */
    public function updateComment(int $id, array $data): array
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        // 敏感词过滤
        if (isset($data['content'])) {
            $data['content'] = $this->filterSensitiveWords($data['content']);
        }

        $updateData = [];
        $fields = ['content'];
        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $updateData[$field] = $data[$field];
            }
        }

        if (!empty($updateData)) {
            $comment->update($updateData);
        }

        $comment->load(['user', 'children.user']);

        return ApiResponse::success($comment, '更新成功');
    }

    /**
     * 删除评论（含子评论）
     */
    public function deleteComment(int $id): array
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        // 触发 before_delete 钩子
        try {
            $hookManager = app(HookManager::class);
            $hookManager->doAction('comment.before_delete', $comment);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        DB::transaction(function () use ($comment) {
            $parentId = $comment->parent_id;

            // 删除子评论的 reaction 和子评论
            $childIds = Comment::where('parent_id', $comment->id)->pluck('id')->toArray();
            if (!empty($childIds)) {
                \App\Apps\CmsproComment\Models\Reaction::whereIn('comment_id', $childIds)->delete();
                Comment::whereIn('id', $childIds)->delete();
            }

            // 删除评论的 reaction
            \App\Apps\CmsproComment\Models\Reaction::where('comment_id', $comment->id)->delete();

            // 删除评论
            $comment->delete();

            // 更新父评论回复数
            if ($parentId > 0) {
                $actualCount = Comment::where('parent_id', $parentId)->where('status', 1)->count();
                Comment::where('id', $parentId)->update(['reply_count' => $actualCount]);
            }
        });

        // 触发 after_delete 钩子
        try {
            $hookManager = app(HookManager::class);
            $hookManager->doAction('comment.after_delete', $comment);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 切换置顶状态
     */
    public function toggleTop(int $id): array
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        $newVal = $comment->is_top ? 0 : 1;
        $comment->update(['is_top' => $newVal]);

        return ApiResponse::success($comment, $newVal ? '置顶成功' : '取消置顶成功');
    }

    /**
     * 切换精选状态
     */
    public function togglePinned(int $id): array
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        $newVal = $comment->is_pinned ? 0 : 1;
        $comment->update(['is_pinned' => $newVal]);

        return ApiResponse::success($comment, $newVal ? '精选成功' : '取消精选成功');
    }

    /**
     * 审核评论
     */
    public function auditComment(int $id, array $data): array
    {
        $comment = Comment::find($id);

        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        $status = $data['status'] ?? 0;
        if (!in_array($status, [1, 2, 3])) {
            return ApiResponse::error(40001, '无效的审核状态');
        }

        $comment->update(['status' => $status]);

        // 审核通过时更新父评论回复数
        if ($status === 1 && $comment->parent_id > 0) {
            $actualCount = Comment::where('parent_id', $comment->parent_id)->where('status', 1)->count();
            Comment::where('id', $comment->parent_id)->update(['reply_count' => $actualCount]);
        }

        // 触发 after_audit 钩子
        try {
            $hookManager = app(HookManager::class);
            $hookManager->doAction('comment.after_audit', $comment, $status);
        } catch (\Throwable $e) {
            // 钩子异常不影响主流程
        }

        $statusNames = [1 => '审核通过', 2 => '已拒绝', 3 => '已隐藏'];

        return ApiResponse::success($comment, $statusNames[$status] ?? '审核完成');
    }

    /**
     * 频率限制检查
     */
    protected function checkCommentInterval(array $data): bool|string
    {
        $interval = (int) $this->getConfigValue('comment_interval', 30);
        if ($interval <= 0) {
            return true;
        }

        $query = Comment::where('create_time', '>', now()->subSeconds($interval));

        if (!empty($data['user_id'])) {
            $query->where('user_id', $data['user_id']);
        } elseif (!empty($data['ip'])) {
            $query->where('ip', $data['ip']);
        } else {
            return true;
        }

        if ($query->exists()) {
            return "评论太频繁，请{$interval}秒后再试";
        }

        return true;
    }

    /**
     * 敏感词过滤
     */
    protected function filterSensitiveWords(string $content): string
    {
        $wordsStr = $this->getConfigValue('sensitive_words', '');

        if (empty($wordsStr)) {
            return $content;
        }

        $words = array_filter(array_map('trim', explode("\n", $wordsStr)));

        foreach ($words as $word) {
            if ($word !== '') {
                $content = str_replace($word, '***', $content);
            }
        }

        return $content;
    }

    /**
     * 递归构建嵌套关联加载数组
     * 例如 maxDepth=3 生成: ['user', 'children'=>..., 'children.user', 'children.replyToUser', 'children.children.user', 'children.children.replyToUser']
     */
    protected function buildNestedRelations(int $maxDepth): array
    {
        $relations = ['user'];

        for ($i = 0; $i < $maxDepth; $i++) {
            $prefix = str_repeat('children.', $i);

            if ($i === 0) {
                // 第一层 children 需要约束条件
                $relations['children'] = function ($q) {
                    $q->where('status', 1)->orderBy('create_time', 'asc');
                };
            } else {
                // 更深层也需要约束
                $relations[$prefix . 'children'] = function ($q) {
                    $q->where('status', 1)->orderBy('create_time', 'asc');
                };
            }

            $relations[] = $prefix . 'user';
            $relations[] = $prefix . 'replyToUser';
        }

        return $relations;
    }

    /**
     * 从 ConfigItem 表读取配置值
     */
    protected function getConfigValue(string $name, mixed $default = null): mixed
    {
        $item = ConfigItem::where('code', 'app_cmspro_comment_' . $name)->first();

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
