<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Report;

class ReportService
{
    public function getList(array $params = []): array
    {
        $query = Report::query()->with('software');

        if (!empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        $total = $query->count();
        $items = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => [
                'items' => $items,
                'pagination' => ['page' => (int)$page, 'limit' => (int)$limit, 'total' => $total],
            ],
        ];
    }

    public function store(int $userId, array $data): array
    {
        $data['reporter_id'] = $userId;
        $data['status'] = 'pending';
        $report = Report::create($data);
        return ['code' => 0, 'msg' => '举报已提交', 'data' => $report];
    }

    public function handle(int $id, string $status, string $result = ''): array
    {
        $report = Report::find($id);
        if (!$report) {
            return ['code' => 40901, 'msg' => '举报不存在'];
        }

        if (!in_array($status, ['valid', 'invalid', 'resolved'])) {
            return ['code' => 40902, 'msg' => '无效的处理状态'];
        }

        $report->update([
            'status' => $status,
            'result' => $result,
        ]);

        // 通知举报者
        if ($report->reporter_id) {
            $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
            $statusText = ['valid' => '有效', 'invalid' => '无效', 'resolved' => '已解决'];
            $softwareName = $report->software ? $report->software->name : '';
            $notificationService->sendToUser(
                $report->reporter_id,
                'report_result',
                '举报处理结果',
                "您举报的软件「{$softwareName}」处理结果：{$statusText[$status]}。" . ($result ? "详情：{$result}" : '')
            );
        }

        return ['code' => 0, 'msg' => '处理成功'];
    }
}
