<?php

namespace App\Apps\CmsproComment\Controllers\User;

use App\Apps\CmsproComment\Services\CommentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    protected CommentService $commentService;

    public function __construct(CommentService $commentService)
    {
        $this->commentService = $commentService;
    }

    /**
     * 我的评论页面
     */
    public function index()
    {
        return view('cmspro.comment::User.comments.index');
    }

    /**
     * 我的评论列表API
     */
    public function list(Request $request)
    {
        $user = auth()->user();

        $params = [
            'user_id' => $user->id,
            'per_page' => $request->input('limit', 20),
        ];

        $result = $this->commentService->getComments($params);

        $items = $result['data']['items'] ?? [];
        $total = $result['data']['pagination']['total'] ?? 0;

        $data = array_map(function ($item) {
            $createTime = $item['create_time'];
            if ($createTime instanceof \DateTimeInterface) {
                $createTime = $createTime->format('Y-m-d H:i:s');
            }
            return [
                'id' => $item['id'],
                'target_type' => $item['target_type'],
                'target_id' => $item['target_id'],
                'content' => mb_substr($item['content'], 0, 100),
                'like_count' => $item['like_count'],
                'reply_count' => $item['reply_count'],
                'status' => $item['status'],
                'create_time' => $createTime,
            ];
        }, $items);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $total,
            'data' => $data,
        ]);
    }

    /**
     * 删除自己的评论
     */
    public function destroy(int $id)
    {
        $user = auth()->user();
        $result = $this->commentService->getComment($id);

        if ($result['code'] !== 0) {
            return response()->json(['code' => 1, 'msg' => '评论不存在', 'data' => null]);
        }

        $comment = $result['data'];
        if ($comment['user_id'] !== $user->id) {
            return response()->json(['code' => 1, 'msg' => '无权删除此评论', 'data' => null]);
        }

        $result = $this->commentService->deleteComment($id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }
}
