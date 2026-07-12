<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Models\Favorite;
use App\Apps\CmsproForum\Models\Topic;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FavoriteApiController extends Controller
{
    /**
     * 收藏/取消收藏
     */
    public function toggle($id)
    {
        $topic = Topic::find($id);

        if (!$topic) {
            return response()->json(['code' => 40401, 'message' => '帖子不存在', 'data' => null]);
        }

        $userId = Auth::id();
        $existing = Favorite::where('user_id', $userId)
            ->where('topic_id', $id)
            ->first();

        $result = DB::transaction(function () use ($userId, $id, $existing) {
            if ($existing) {
                // 取消收藏
                $existing->delete();
                Topic::where('id', $id)->decrement('favorite_count');

                return ['action' => 'unfavorite', 'favorited' => false];
            }

            // 收藏
            Favorite::create([
                'user_id' => $userId,
                'topic_id' => $id,
            ]);
            Topic::where('id', $id)->increment('favorite_count');

            return ['action' => 'favorite', 'favorited' => true];
        });

        // 补充最新计数
        $topic->refresh();
        $result['count'] = $topic->favorite_count;

        $message = $result['favorited'] ? '收藏成功' : '取消收藏成功';

        return response()->json(['code' => 0, 'message' => $message, 'data' => $result]);
    }
}
