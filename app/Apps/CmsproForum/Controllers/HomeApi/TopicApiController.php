<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Services\ReplyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TopicApiController extends Controller
{
    protected $replyService;

    public function __construct(ReplyService $replyService)
    {
        $this->replyService = $replyService;
    }

    /**
     * 采纳最佳回复（仅帖子作者）
     */
    public function acceptBestReply(Request $request, $id, $replyId)
    {
        $result = $this->replyService->acceptBestReply((int) $id, (int) $replyId, Auth::id());

        return response()->json($result);
    }
}
