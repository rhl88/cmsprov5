<?php

namespace App\Apps\CmsproComment\Controllers\HomeApi;

use App\Apps\CmsproComment\Services\CommentService;
use App\Apps\CmsproComment\Services\ReactionService;
use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;

class CommentApiController extends Controller
{
    protected CommentService $commentService;
    protected ReactionService $reactionService;

    public function __construct(CommentService $commentService, ReactionService $reactionService)
    {
        $this->commentService = $commentService;
        $this->reactionService = $reactionService;
    }

    /**
     * 前端配置（无需登录）
     */
    public function config()
    {
        return response()->json([
            'code' => 0,
            'message' => 'success',
            'data' => [
                'is_logged_in' => auth()->check(),
                'enable_anonymous' => (bool) $this->getConfigValue('enable_anonymous', false),
                'enable_like' => (bool) $this->getConfigValue('enable_like', true),
                'enable_dislike' => (bool) $this->getConfigValue('enable_dislike', false),
                'need_review' => (bool) $this->getConfigValue('need_review', true),
                'max_depth' => (int) $this->getConfigValue('max_depth', 3),
                'per_page' => (int) $this->getConfigValue('per_page', 20),
            ],
        ]);
    }

    /**
     * 评论列表（按目标对象查询）
     */
    public function list(Request $request)
    {
        $request->validate([
            'target_type' => 'required|string|max:100',
            'target_id' => 'required|integer',
        ]);

        $result = $this->commentService->getCommentsByTarget(
            $request->input('target_type'),
            $request->input('target_id'),
            ['per_page' => $request->input('per_page', 20)]
        );

        return response()->json($result);
    }

    /**
     * 评论详情
     */
    public function show(int $id)
    {
        $result = $this->commentService->getComment($id);
        return response()->json($result);
    }

    /**
     * 创建评论（登录用户）
     */
    public function store(Request $request)
    {
        $request->validate([
            'target_type' => 'required|string|max:100',
            'target_id' => 'required|integer',
            'content' => 'required|string|min:1|max:5000',
            'parent_id' => 'nullable|integer',
            'reply_to_user_id' => 'nullable|integer',
        ]);

        $user = auth()->user();

        $data = [
            'target_type' => $request->input('target_type'),
            'target_id' => $request->input('target_id'),
            'user_id' => $user->id,
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id', 0),
            'reply_to_user_id' => $request->input('reply_to_user_id'),
            'ip' => $request->ip(),
        ];

        $result = $this->commentService->createComment($data);

        return response()->json($result);
    }

    /**
     * 匿名评论（无需登录）
     */
    public function anonymousStore(Request $request)
    {
        $enableAnonymous = $this->getConfigValue('enable_anonymous', false);
        if (!$enableAnonymous) {
            return response()->json(['code' => 40301, 'message' => '未开启匿名评论功能', 'data' => null]);
        }

        $request->validate([
            'target_type' => 'required|string|max:100',
            'target_id' => 'required|integer',
            'nickname' => 'required|string|max:50',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|url|max:200',
            'content' => 'required|string|min:1|max:5000',
            'parent_id' => 'nullable|integer',
            'reply_to_user_id' => 'nullable|integer',
        ]);

        $data = [
            'target_type' => $request->input('target_type'),
            'target_id' => $request->input('target_id'),
            'nickname' => $request->input('nickname'),
            'email' => $request->input('email'),
            'website' => $request->input('website'),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id', 0),
            'reply_to_user_id' => $request->input('reply_to_user_id'),
            'ip' => $request->ip(),
        ];

        $result = $this->commentService->createComment($data);

        return response()->json($result);
    }

    /**
     * 更新评论
     */
    public function update(Request $request, int $id)
    {
        $user = auth()->user();
        $result = $this->commentService->getComment($id);

        if ($result['code'] !== 0) {
            return response()->json($result);
        }

        $comment = $result['data'];
        if ($comment['user_id'] !== $user->id) {
            return response()->json(['code' => 40301, 'message' => '无权编辑此评论', 'data' => null]);
        }

        $request->validate([
            'content' => 'required|string|min:1|max:5000',
        ]);

        $result = $this->commentService->updateComment($id, [
            'content' => $request->input('content'),
        ]);

        return response()->json($result);
    }

    /**
     * 删除评论
     */
    public function destroy(int $id)
    {
        $user = auth()->user();
        $result = $this->commentService->getComment($id);

        if ($result['code'] !== 0) {
            return response()->json($result);
        }

        $comment = $result['data'];
        if ($comment['user_id'] !== $user->id) {
            return response()->json(['code' => 40301, 'message' => '无权删除此评论', 'data' => null]);
        }

        $result = $this->commentService->deleteComment($id);

        return response()->json($result);
    }

    /**
     * 切换点赞/点踩
     */
    public function toggleReaction(Request $request, int $id)
    {
        $request->validate([
            'type' => 'required|string|in:like,dislike',
        ]);

        $user = auth()->user();

        $result = $this->reactionService->toggleReaction($id, [
            'user_id' => $user->id,
            'type' => $request->input('type'),
        ]);

        return response()->json($result);
    }

    /**
     * 检查是否已反应
     */
    public function isReacted(int $id)
    {
        $user = auth()->user();

        $result = $this->reactionService->isReacted($id, $user->id);

        return response()->json($result);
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

        return $item->value;
    }
}
