<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Notification;

class NotificationService
{
    public function getList(array $params = []): array
    {
        $query = Notification::query();

        if (!empty($params['user_id'])) {
            $query->where(function ($q) use ($params) {
                $q->where('user_id', $params['user_id'])
                  ->orWhereNull('user_id');
            });
        }

        if (!empty($params['type'])) {
            $query->where('type', $params['type']);
        }

        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        $total = $query->count();
        $items = $query->orderBy('pinned', 'desc')
            ->orderBy('id', 'desc')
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
        $notification = Notification::create($data);
        return ['code' => 0, 'msg' => '创建成功', 'data' => $notification];
    }

    public function update(int $id, array $data): array
    {
        $notification = Notification::find($id);
        if (!$notification) {
            return ['code' => 40601, 'msg' => '通知不存在'];
        }

        $notification->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $notification];
    }

    public function destroy(int $id): array
    {
        $notification = Notification::find($id);
        if (!$notification) {
            return ['code' => 40601, 'msg' => '通知不存在'];
        }

        $notification->delete();
        return ['code' => 0, 'msg' => '删除成功'];
    }

    public function markAsRead(int $id, int $userId): array
    {
        $notification = Notification::find($id);
        if (!$notification) {
            return ['code' => 40601, 'msg' => '通知不存在'];
        }

        $notification->update(['is_read' => 1]);
        return ['code' => 0, 'msg' => '已标记为已读'];
    }

    public function markAllAsRead(int $userId): array
    {
        Notification::where('user_id', $userId)
            ->where('is_read', 0)
            ->update(['is_read' => 1]);
        return ['code' => 0, 'msg' => '已全部标为已读'];
    }

    public function getUnreadCount(int $userId): int
    {
        return Notification::where('user_id', $userId)
            ->where('is_read', 0)
            ->count();
    }

    public function sendToUser(int $userId, string $type, string $title, string $content): void
    {
        Notification::create([
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'user_id' => $userId,
        ]);
    }

    public function broadcast(string $type, string $title, string $content): void
    {
        Notification::create([
            'type' => $type,
            'title' => $title,
            'content' => $content,
            'user_id' => null,
        ]);
    }
}
