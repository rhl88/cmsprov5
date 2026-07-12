<?php

namespace App\Apps\CmsproComment\Controllers\Admin;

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
     * 评论列表页面
     */
    public function index()
    {
        return view('cmspro.comment::Admin.comments.index');
    }

    /**
     * 评论列表API（Layui table）
     */
    public function list(Request $request)
    {
        $params = [
            'target_type' => $request->input('target_type'),
            'status' => $request->input('status'),
            'keyword' => $request->input('keyword'),
            'per_page' => $request->input('limit', 20),
        ];

        $result = $this->commentService->getComments(array_filter($params, fn($v) => $v !== null && $v !== ''));

        $items = $result['data']['items'] ?? [];
        $total = $result['data']['pagination']['total'] ?? 0;

        // 展平数据供 Layui table 使用
        $data = array_map(function ($item) {
            $createTime = $item['create_time'];
            if ($createTime instanceof \DateTimeInterface) {
                $createTime = $createTime->format('Y-m-d H:i:s');
            }
            return [
                'id' => $item['id'],
                'target_type' => $item['target_type'],
                'target_id' => $item['target_id'],
                'author_name' => $item['user'] ? ($item['user']['nickname'] ?? $item['user']['username'] ?? '匿名') : ($item['nickname'] ?? '匿名'),
                'content' => mb_substr($item['content'], 0, 100),
                'like_count' => $item['like_count'],
                'dislike_count' => $item['dislike_count'],
                'reply_count' => $item['reply_count'],
                'status' => $item['status'],
                'is_top' => $item['is_top'],
                'is_pinned' => $item['is_pinned'],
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
     * 评论详情API
     */
    public function show(int $id)
    {
        $result = $this->commentService->getComment($id);
        return response()->json($result);
    }

    /**
     * 审核评论
     */
    public function audit(Request $request, int $id)
    {
        $statusMap = ['approved' => 1, 'rejected' => 2, 'hidden' => 3];
        $status = $request->input('status');

        if (!isset($statusMap[$status])) {
            return response()->json(['code' => 1, 'msg' => '无效的审核状态', 'data' => null]);
        }

        $result = $this->commentService->auditComment($id, ['status' => $statusMap[$status]]);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 切换置顶
     */
    public function toggleTop(int $id)
    {
        $result = $this->commentService->toggleTop($id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 切换精选
     */
    public function togglePinned(int $id)
    {
        $result = $this->commentService->togglePinned($id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 删除评论
     */
    public function destroy(int $id)
    {
        $result = $this->commentService->deleteComment($id);

        return response()->json([
            'code' => $result['code'] === 0 ? 0 : 1,
            'msg' => $result['message'],
            'data' => $result['data'],
        ]);
    }

    /**
     * 批量删除评论
     */
    public function batchDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['code' => 1, 'msg' => '请选择要删除的评论', 'data' => null]);
        }

        $successCount = 0;
        foreach ($ids as $id) {
            $result = $this->commentService->deleteComment((int) $id);
            if ($result['code'] === 0) {
                $successCount++;
            }
        }

        return response()->json(['code' => 0, 'msg' => "成功删除{$successCount}条评论", 'data' => null]);
    }
}
