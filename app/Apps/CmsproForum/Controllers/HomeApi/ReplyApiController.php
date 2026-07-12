<?php

namespace App\Apps\CmsproForum\Controllers\HomeApi;

use App\Apps\CmsproForum\Services\ReplyService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ReplyApiController extends Controller
{
    protected $replyService;

    public function __construct(ReplyService $replyService)
    {
        $this->replyService = $replyService;
    }

    /**
     * 回复帖子
     */
    public function store(Request $request, $id)
    {
        // 未登录时返回提示
        if (!Auth::check()) {
            return response()->json([
                'code' => 40101,
                'message' => '请先登录后再回复',
                'data' => null,
                'timestamp' => time(),
            ]);
        }

        $validated = $request->validate([
            'content' => 'required|string|min:2',
            // parent_id=0 表示顶层回复（非楼中楼），此时跳过 exists 校验
            'parent_id' => 'nullable|integer|exclude_if:parent_id,0|exists:app_cmspro_forum_replies,id',
        ], [
            'content.required' => '回复内容不能为空',
            'content.min' => '回复内容至少需要2个字符',
            'content.string' => '回复内容格式不正确',
            'parent_id.integer' => '回复ID格式不正确',
            'parent_id.exists' => '被回复的评论不存在',
        ]);

        $result = $this->replyService->createReply(Auth::id(), (int) $id, array_merge($validated, [
            'ip' => $request->ip(),
        ]));

        return response()->json($result);
    }

    /**
     * 更新回复
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'content' => 'required|string|min:2',
        ], [
            'content.required' => '回复内容不能为空',
            'content.min' => '回复内容至少需要2个字符',
            'content.string' => '回复内容格式不正确',
        ]);

        $result = $this->replyService->updateReply((int) $id, Auth::id(), $validated);

        return response()->json($result);
    }

    /**
     * 删除回复（仅作者本人或论坛管理员可操作）
     */
    public function destroy($id)
    {
        $result = $this->replyService->deleteReply((int) $id, Auth::id());

        return response()->json($result);
    }

    /**
     * 获取楼中楼分页数据（无需登录）
     */
    public function children(Request $request, $id)
    {
        $perPage = forum_config('sub_replies_per_page', 10);
        $result = $this->replyService->getChildren((int) $id, $perPage);

        return response()->json($result);
    }
}
