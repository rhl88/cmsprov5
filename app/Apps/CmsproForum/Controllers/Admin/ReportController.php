<?php

namespace App\Apps\CmsproForum\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Apps\CmsproForum\Models\Report;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * 返回举报列表页面，支持按状态筛选
     */
    public function index(Request $request)
    {
        $query = Report::with(['user', 'handler']);

        // 按状态筛选
        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        $reports = $query->orderBy('create_time', 'desc')
            ->paginate(20)
            ->appends($request->all());

        return view('cmspro.forum::Admin.reports.index', compact('reports'));
    }

    /**
     * 处理举报（status: 1=已处理, 2=已驳回）
     */
    public function handle(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|integer|in:1,2',
            'handle_result' => 'required|string|max:255',
        ], [
            'status.required' => '处理状态不能为空',
            'status.in' => '无效的处理状态',
            'handle_result.required' => '处理结果不能为空',
        ]);

        $report = Report::find($id);
        if (!$report) {
            return response()->json(['code' => 1, 'msg' => '举报记录不存在', 'data' => null]);
        }

        if ($report->status !== 0) {
            return response()->json(['code' => 1, 'msg' => '该举报已被处理', 'data' => null]);
        }

        $adminUser = $request->user('admin');
        $handlerId = $adminUser ? $adminUser->id : 0;

        $report->update([
            'handler_id' => $handlerId,
            'status' => $request->input('status'),
            'handle_result' => $request->input('handle_result'),
        ]);

        // 如果确认违规（status=1），删除被举报内容
        if ((int) $request->input('status') === 1) {
            $this->deleteReportedContent($report->reportable_type, $report->reportable_id);
        }

        $statusNames = [1 => '已处理', 2 => '已驳回'];
        return response()->json(['code' => 0, 'msg' => $statusNames[$request->input('status')], 'data' => $report->load(['user', 'handler'])]);
    }

    /**
     * 删除被举报的内容
     */
    private function deleteReportedContent(string $type, int $id): void
    {
        if ($type === 'topic') {
            $topic = \App\Apps\CmsproForum\Models\Topic::find($id);
            if (!$topic) {
                return;
            }
            \App\Apps\CmsproForum\Models\TopicTag::where('topic_id', $id)->delete();
            \App\Apps\CmsproForum\Models\Category::where('id', $topic->category_id)->decrement('topic_count');
            $topic->delete();
        }

        if ($type === 'reply') {
            $reply = \App\Apps\CmsproForum\Models\Reply::find($id);
            if (!$reply) {
                return;
            }
            $topicId = $reply->topic_id;
            \App\Apps\CmsproForum\Models\Reply::where('parent_id', $reply->id)->delete();
            $reply->delete();
            $actualCount = \App\Apps\CmsproForum\Models\Reply::where('topic_id', $topicId)
                ->where('status', 1)
                ->count();
            \App\Apps\CmsproForum\Models\Topic::where('id', $topicId)->update(['reply_count' => $actualCount]);
        }
    }

    /**
     * 举报列表API（返回JSON，供Layui table使用）
     */
    public function list(Request $request)
    {
        $page = $request->input('page', 1);
        $limit = $request->input('limit', 20);

        $query = Report::with(['user', 'handler']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('type')) {
            $query->where('reportable_type', $request->input('type'));
        }

        $reports = $query->orderBy('create_time', 'desc')
            ->paginate($limit, ['*'], 'page', $page);

        // 将关联数据展平为 Layui table 列所需的扁平字段
        $items = $reports->items();
        $data = array_map(function ($report) {
            /** @var Report $report */
            // 加载多态关联以获取内容摘要
            if (!$report->relationLoaded('reportable')) {
                $report->load('reportable');
            }
            return [
                'id' => $report->id,
                'reportable_type' => $report->reportable_type,
                'reportable_summary' => $this->getReportableSummary($report),
                'reason' => $report->reason,
                'reporter_name' => $report->user?->nickname ?? $report->user?->username ?? '-',
                'status' => $report->status,
                'created_at' => $report->create_time ? $report->create_time->format('Y-m-d H:i:s') : '',
                'handled_at' => $report->update_time && $report->status !== 0 ? $report->update_time->format('Y-m-d H:i:s') : '',
            ];
        }, $items);

        return response()->json([
            'code' => 0,
            'msg' => '',
            'count' => $reports->total(),
            'data' => $data,
        ]);
    }

    /**
     * 获取被举报内容的摘要信息
     */
    private function getReportableSummary(Report $report): string
    {
        try {
            $target = $report->reportable;
            if (!$target) {
                return '（内容已被删除）';
            }
            if ($report->reportable_type === 'topic') {
                return '帖子：' . $target->title;
            }
            if ($report->reportable_type === 'reply') {
                $content = strip_tags($target->content_html ?? $target->content ?? '');
                return '回复：' . mb_substr($content, 0, 80);
            }
            return '（未知类型）';
        } catch (\Throwable $e) {
            return '（内容加载失败）';
        }
    }
}
