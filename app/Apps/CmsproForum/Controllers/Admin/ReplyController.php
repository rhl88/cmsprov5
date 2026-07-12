<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Topic;
use Illuminate\Http\Request;

class ReplyController extends Controller
{
    /**
     * 返回回复列表页面，支持按帖子/状态筛选
     */
    public function index(Request $request)
    {
        $query = Reply::with(['user', 'topic']);

        // 按帖子ID筛选
        if ($request->filled('topic_id')) {
            $query->where('topic_id', $request->input('topic_id'));
        }

        // 按状态筛选
        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $replies = $query->orderBy('create_time', 'desc')
            ->paginate(20)
            ->appends($request->all());

        return view('cmspro.forum::Admin.replies.index', compact('replies'));
    }

    /**
     * 审核回复（status: approved=通过, hidden=隐藏）
     */
    public function audit(Request $request, $id)
    {
        $statusMap = ['approved' => 1, 'hidden' => 2];
        $status = $request->input('status');
        if (!isset($statusMap[$status])) {
            return response()->json(['code' => 1, 'msg' => '无效的审核状态', 'data' => null]);
        }

        $reply = Reply::find($id);
        if (!$reply) {
            return response()->json(['code' => 1, 'msg' => '回复不存在', 'data' => null]);
        }

        $mappedStatus = $statusMap[$status];
        $reply->update(['status' => $mappedStatus]);

        // 审核通过时更新帖子回复计数
        if ($mappedStatus === 1) {
            $actualCount = Reply::where('topic_id', $reply->topic_id)
                ->where('status', 1)
                ->count();
            Topic::where('id', $reply->topic_id)->update(['reply_count' => $actualCount]);
        }

        $statusNames = ['approved' => '审核通过', 'hidden' => '已隐藏'];
        return response()->json(['code' => 0, 'msg' => $statusNames[$status], 'data' => $reply]);
    }

    /**
     * 删除回复
     */
    public function destroy($id)
    {
        $reply = Reply::find($id);
        if (!$reply) {
            return response()->json(['code' => 1, 'msg' => '回复不存在', 'data' => null]);
        }

        $topicId = $reply->topic_id;

        // 删除子回复
        Reply::where('parent_id', $reply->id)->delete();

        // 删除回复本身
        $reply->delete();

        // 更新帖子回复计数
        $actualCount = Reply::where('topic_id', $topicId)->where('status', 1)->count();
        Topic::where('id', $topicId)->update(['reply_count' => $actualCount]);

        return response()->json(['code' => 0, 'msg' => '删除成功', 'data' => null]);
    }

    /**
     * 批量删除回复
     */
    public function batchDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return response()->json(['code' => 1, 'msg' => '请选择要删除的回复', 'data' => null]);
        }

        // 收集受影响的帖子ID
        $topicIds = Reply::whereIn('id', $ids)->pluck('topic_id')->unique()->toArray();

        // 删除子回复
        Reply::whereIn('parent_id', $ids)->delete();
        // 删除回复
        Reply::whereIn('id', $ids)->delete();

        // 更新受影响帖子的回复计数
        foreach ($topicIds as $topicId) {
            $actualCount = Reply::where('topic_id', $topicId)->where('status', 1)->count();
            Topic::where('id', $topicId)->update(['reply_count' => $actualCount]);
        }

        return response()->json(['code' => 0, 'msg' => '批量删除成功', 'data' => null]);
    }

    /**
     * 回复列表API（返回JSON，供Layui table使用）
     */
    public function list(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = Reply::with(['user', 'topic']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $statusMap = ['pending' => 0, 'approved' => 1, 'hidden' => 2];
            $statusVal = $statusMap[$request->input('status')] ?? null;
            if ($statusVal !== null) {
                $query->where('status', $statusVal);
            }
        }
        if ($request->filled('topic_id')) {
            $query->where('topic_id', $request->input('topic_id'));
        }
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('content', 'like', "%{$keyword}%")
                  ->orWhereHas('user', function ($q2) use ($keyword) {
                      $q2->where('nickname', 'like', "%{$keyword}%")
                         ->orWhere('username', 'like', "%{$keyword}%");
                  });
            });
        }

        $replies = $query->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        $statusLabelMap = [0 => 'pending', 1 => 'approved', 2 => 'hidden'];
        $items = $replies->items();
        $data = array_map(function ($reply) use ($statusLabelMap) {
            /** @var Reply $reply */
            return [
                'id' => $reply->id,
                'content' => $reply->content,
                'topic_title' => $reply->topic?->title ?? '-',
                'author_name' => $reply->user?->nickname ?? $reply->user?->username ?? '-',
                'status' => $statusLabelMap[$reply->status] ?? 'pending',
                'created_at' => $reply->create_time,
            ];
        }, $items);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $replies->total(),
            'data' => $data,
        ]);
    }
}
