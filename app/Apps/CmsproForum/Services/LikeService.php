<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Like;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class LikeService
{
    /**
     * 点赞/取消点赞（多态），更新目标 like_count
     * type: topic / reply
     */
    public function toggleLike(int $userId, string $type, int $id): array
    {
        // 验证目标类型
        $likeableType = $this->getLikeableType($type);
        if (!$likeableType) {
            return ApiResponse::error(40001, '无效的点赞目标类型');
        }

        // 验证目标是否存在
        $target = $likeableType::find($id);
        if (!$target) {
            return ApiResponse::error(40401, '点赞目标不存在');
        }

        $existing = Like::where('user_id', $userId)
            ->where('likeable_id', $id)
            ->where('likeable_type', $type)
            ->first();

        $result = DB::transaction(function () use ($userId, $type, $id, $existing, $likeableType) {
            if ($existing) {
                // 取消点赞
                $existing->delete();
                $likeableType::where('id', $id)->decrement('like_count');

                return ['action' => 'unlike', 'liked' => false];
            }

            // 点赞
            Like::create([
                'user_id' => $userId,
                'likeable_id' => $id,
                'likeable_type' => $type,
            ]);
            $likeableType::where('id', $id)->increment('like_count');

            return ['action' => 'like', 'liked' => true];
        });

        // 补充最新计数
        $target->refresh();
        $result['count'] = $target->like_count;

        $message = $result['liked'] ? '点赞成功' : '取消点赞成功';

        return ApiResponse::success($result, $message);
    }

    /**
     * 检查是否已点赞
     */
    public function isLiked(int $userId, string $type, int $id): array
    {
        $likeableType = $this->getLikeableType($type);
        if (!$likeableType) {
            return ApiResponse::error(40001, '无效的点赞目标类型');
        }

        $liked = Like::where('user_id', $userId)
            ->where('likeable_id', $id)
            ->where('likeable_type', $type)
            ->exists();

        return ApiResponse::success(['liked' => $liked]);
    }

    /**
     * 获取点赞目标对应的模型类
     */
    private function getLikeableType(string $type): ?string
    {
        return match ($type) {
            'topic' => Topic::class,
            'reply' => Reply::class,
            default => null,
        };
    }
}
