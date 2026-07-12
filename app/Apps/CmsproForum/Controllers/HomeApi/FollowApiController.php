<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Models\Category;
use App\Apps\CmsproForum\Models\Follow;
use App\Apps\CmsproForum\Models\Tag;
use App\Models\User;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FollowApiController extends Controller
{
    /**
     * 关注/取消关注
     * type: user / category / tag
     */
    public function toggle($type, $id)
    {
        // 验证目标类型
        $followableClass = $this->getFollowableClass($type);
        if (!$followableClass) {
            return response()->json(['code' => 40001, 'message' => '无效的关注目标类型', 'data' => null]);
        }

        // 验证目标是否存在
        $target = $followableClass::find($id);
        if (!$target) {
            return response()->json(['code' => 40401, 'message' => '关注目标不存在', 'data' => null]);
        }

        // 不能关注自己
        if ($type === 'user' && $id == Auth::id()) {
            return response()->json(['code' => 40001, 'message' => '不能关注自己', 'data' => null]);
        }

        $userId = Auth::id();
        $existing = Follow::where('user_id', $userId)
            ->where('followable_id', $id)
            ->where('followable_type', $type)
            ->first();

        $result = DB::transaction(function () use ($userId, $type, $id, $existing) {
            if ($existing) {
                // 取消关注
                $existing->delete();

                return ['action' => 'unfollow', 'followed' => false];
            }

            // 关注
            Follow::create([
                'user_id' => $userId,
                'followable_id' => $id,
                'followable_type' => $type,
            ]);

            return ['action' => 'follow', 'followed' => true];
        });

        $message = $result['followed'] ? '关注成功' : '取消关注成功';

        return response()->json(['code' => 0, 'message' => $message, 'data' => $result]);
    }

    /**
     * 获取关注目标对应的模型类
     */
    private function getFollowableClass(string $type): ?string
    {
        return match ($type) {
            'user' => User::class,
            'category' => Category::class,
            'tag' => Tag::class,
            default => null,
        };
    }
}
