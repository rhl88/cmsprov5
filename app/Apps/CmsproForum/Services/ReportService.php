<?php

namespace App\Apps\CmsproForum\Services;

use App\Apps\CmsproForum\Models\Reply;
use App\Apps\CmsproForum\Models\Report;
use App\Apps\CmsproForum\Models\Topic;
use App\Http\Responses\ApiResponse;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * 创建举报
     * type: topic / reply
     */
    public function createReport(int $userId, string $type, int $id, string $reason, ?string $description = null): array
    {
        // 验证目标类型
        $reportableClass = $this->getReportableClass($type);
        if (!$reportableClass) {
            return ApiResponse::error(40001, '无效的举报目标类型');
        }

        // 验证目标是否存在
        $target = $reportableClass::find($id);
        if (!$target) {
            return ApiResponse::error(40401, '举报目标不存在');
        }

        // 检查是否已举报过
        $exists = Report::where('user_id', $userId)
            ->where('reportable_id', $id)
            ->where('reportable_type', $type)
            ->where('status', 0)
            ->exists();

        if ($exists) {
            return ApiResponse::error(40001, '您已举报过该内容，请等待处理');
        }

        $report = Report::create([
            'user_id' => $userId,
            'reportable_id' => $id,
            'reportable_type' => $type,
            'reason' => $reason,
            'description' => $description,
            'status' => 0,
        ]);

        $report->load('user');

        return ApiResponse::success($report, '举报已提交');
    }

    /**
     * 处理举报（status: 1-已处理/2-已驳回），如果已处理则同时删除被举报内容
     */
    public function handleReport(int $reportId, int $handlerId, int $status, string $result): array
    {
        $report = Report::find($reportId);

        if (!$report) {
            return ApiResponse::error(40401, '举报记录不存在');
        }

        if ($report->status !== 0) {
            return ApiResponse::error(40001, '该举报已被处理');
        }

        if (!in_array($status, [1, 2])) {
            return ApiResponse::error(40001, '无效的处理状态');
        }

        DB::transaction(function () use ($report, $handlerId, $status, $result) {
            $report->update([
                'handler_id' => $handlerId,
                'status' => $status,
                'handle_result' => $result,
            ]);

            // 如果已处理（确认违规），删除被举报内容
            if ($status === 1) {
                $this->deleteReportedContent($report->reportable_type, $report->reportable_id);
            }
        });

        $statusNames = [1 => '已处理', 2 => '已驳回'];

        return ApiResponse::success($report->load(['user', 'handler']), $statusNames[$status]);
    }

    /**
     * 获取举报列表
     */
    public function getReports(array $filters, int $perPage): array
    {
        $query = Report::with(['user', 'handler']);

        // 按状态筛选
        if (isset($filters['status']) && $filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        // 按目标类型筛选
        if (!empty($filters['reportable_type'])) {
            $query->where('reportable_type', $filters['reportable_type']);
        }

        $query->orderBy('create_time', 'desc');

        $paginator = $query->paginate($perPage);

        return ApiResponse::paginate($paginator);
    }

    /**
     * 删除被举报的内容
     */
    private function deleteReportedContent(string $type, int $id): void
    {
        $reportableClass = $this->getReportableClass($type);

        if (!$reportableClass) {
            return;
        }

        $target = $reportableClass::find($id);
        if (!$target) {
            return;
        }

        if ($type === 'topic') {
            // 删除帖子关联的标签
            \App\Apps\CmsproForum\Models\TopicTag::where('topic_id', $id)->delete();
            // 更新版块计数
            \App\Apps\CmsproForum\Models\Category::where('id', $target->category_id)->decrement('topic_count');
        }

        if ($type === 'reply') {
            // 删除子回复
            \App\Apps\CmsproForum\Models\Reply::where('parent_id', $target->id)->delete();
            // 更新帖子回复计数
            $topicId = $target->topic_id;
            $target->delete();
            $actualCount = Reply::where('topic_id', $topicId)->where('status', 1)->count();
            Topic::where('id', $topicId)->update(['reply_count' => $actualCount]);

            return;
        }

        $target->delete();
    }

    /**
     * 获取举报目标对应的模型类
     */
    private function getReportableClass(string $type): ?string
    {
        return match ($type) {
            'topic' => Topic::class,
            'reply' => Reply::class,
            default => null,
        };
    }
}
