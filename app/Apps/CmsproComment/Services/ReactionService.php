<?php

namespace App\Apps\CmsproComment\Services;

use App\Apps\CmsproComment\Models\Comment;
use App\Apps\CmsproComment\Models\Reaction;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;

class ReactionService
{
    /**
     * 切换点赞/点踩
     */
    public function toggleReaction(int $commentId, array $data): array
    {
        $type = $data['type'] ?? 'like';

        // 检查功能是否启用
        if ($type === 'like') {
            $enabled = $this->getConfigValue('enable_like', true);
            if (!$enabled) {
                return ApiResponse::error(40001, '点赞功能未启用');
            }
        } elseif ($type === 'dislike') {
            $enabled = $this->getConfigValue('enable_dislike', false);
            if (!$enabled) {
                return ApiResponse::error(40001, '点踩功能未启用');
            }
        } else {
            return ApiResponse::error(40001, '无效的反应类型');
        }

        $comment = Comment::find($commentId);
        if (!$comment) {
            return ApiResponse::error(40401, '评论不存在');
        }

        $userId = $data['user_id'] ?? null;
        $ip = $data['ip'] ?? null;

        // 查找已有 reaction
        $existingQuery = Reaction::where('comment_id', $commentId);
        if ($userId) {
            $existingQuery->where('user_id', $userId);
        } else {
            $existingQuery->where('ip', $ip)->whereNull('user_id');
        }
        $existing = $existingQuery->first();

        $result = DB::transaction(function () use ($commentId, $type, $userId, $ip, $existing, $comment) {
            if ($existing) {
                if ($existing->type === $type) {
                    // 同类型：取消反应
                    $existing->delete();
                    if ($type === 'like') {
                        Comment::where('id', $commentId)->where('like_count', '>', 0)->decrement('like_count');
                    } else {
                        Comment::where('id', $commentId)->where('dislike_count', '>', 0)->decrement('dislike_count');
                    }
                    return ['action' => 'cancel', 'type' => $type];
                }

                // 不同类型：切换
                $oldType = $existing->type;
                $existing->update(['type' => $type]);

                if ($oldType === 'like') {
                    Comment::where('id', $commentId)->where('like_count', '>', 0)->decrement('like_count');
                } else {
                    Comment::where('id', $commentId)->where('dislike_count', '>', 0)->decrement('dislike_count');
                }

                if ($type === 'like') {
                    Comment::where('id', $commentId)->increment('like_count');
                } else {
                    Comment::where('id', $commentId)->increment('dislike_count');
                }

                return ['action' => 'switch', 'type' => $type];
            }

            // 新建反应
            Reaction::create([
                'comment_id' => $commentId,
                'user_id' => $userId,
                'ip' => $ip,
                'type' => $type,
            ]);

            if ($type === 'like') {
                Comment::where('id', $commentId)->increment('like_count');
            } else {
                Comment::where('id', $commentId)->increment('dislike_count');
            }

            return ['action' => 'create', 'type' => $type];
        });

        $comment->refresh();
        $result['like_count'] = $comment->like_count;
        $result['dislike_count'] = $comment->dislike_count;

        $actionNames = ['cancel' => '取消成功', 'switch' => '切换成功', 'create' => $type === 'like' ? '点赞成功' : '点踩成功'];

        return ApiResponse::success($result, $actionNames[$result['action']]);
    }

    /**
     * 检查是否已反应
     */
    public function isReacted(int $commentId, ?int $userId = null, ?string $ip = null): array
    {
        $query = Reaction::where('comment_id', $commentId);
        if ($userId) {
            $query->where('user_id', $userId);
        } else {
            $query->where('ip', $ip)->whereNull('user_id');
        }

        $reaction = $query->first();

        return ApiResponse::success([
            'reacted' => $reaction !== null,
            'type' => $reaction?->type,
        ]);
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
