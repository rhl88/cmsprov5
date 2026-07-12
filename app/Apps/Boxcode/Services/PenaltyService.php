<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\PenaltyAction;

class PenaltyService
{
    public function getList(array $params = []): array
    {
        $query = PenaltyAction::query()->with(['user', 'report']);

        if (!empty($params['user_id'])) {
            $query->where('user_id', $params['user_id']);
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

    public function create(array $data): array
    {
        $penalty = PenaltyAction::create($data);

        // 通知被处罚用户
        $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
        $notificationService->sendToUser(
            $data['user_id'],
            'penalty',
            '处罚通知',
            "您收到了一条处罚：{$data['reason']}。处罚措施：{$data['action']}。"
        );

        return ['code' => 0, 'msg' => '处罚创建成功', 'data' => $penalty];
    }
}
