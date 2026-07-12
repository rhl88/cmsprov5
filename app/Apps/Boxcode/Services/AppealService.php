<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Appeal;
use App\Apps\Boxcode\Models\PenaltyAction;

class AppealService
{
    public function getList(array $params = []): array
    {
        $query = Appeal::query()->with(['penalty', 'user']);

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

    public function handle(int $id, string $status, string $reviewNote = '', int $reviewerId = 0): array
    {
        $appeal = Appeal::find($id);
        if (!$appeal) {
            return ['code' => 41001, 'msg' => '申诉不存在'];
        }

        if (!in_array($status, ['approved', 'rejected'])) {
            return ['code' => 41002, 'msg' => '无效的处理状态'];
        }

        $appeal->update([
            'status' => $status,
            'review_note' => $reviewNote,
            'reviewer_id' => $reviewerId,
        ]);

        return ['code' => 0, 'msg' => '处理成功'];
    }

    public function store(array $data): array
    {
        $penalty = PenaltyAction::find($data['penalty_id']);
        if (!$penalty) {
            return ['code' => 41003, 'msg' => '处罚记录不存在'];
        }

        // 检查是否已有进行中的申诉
        $existing = Appeal::where('penalty_id', $data['penalty_id'])
            ->where('user_id', $data['user_id'])
            ->where('status', 'pending')
            ->exists();
        if ($existing) {
            return ['code' => 41004, 'msg' => '该处罚已有待审核的申诉'];
        }

        $appeal = Appeal::create($data);
        return ['code' => 0, 'msg' => '申诉已提交', 'data' => $appeal];
    }
}
