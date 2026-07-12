<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Services\LikeService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class LikeApiController extends Controller
{
    /**
     * 帖子点赞/取消
     */
    public function toggleTopic($id)
    {
        $likeService = new LikeService();
        $result = $likeService->toggleLike(Auth::id(), 'topic', (int) $id);

        return response()->json($result);
    }

    /**
     * 回复点赞/取消
     */
    public function toggleReply($id)
    {
        $likeService = new LikeService();
        $result = $likeService->toggleLike(Auth::id(), 'reply', (int) $id);

        return response()->json($result);
    }
}
