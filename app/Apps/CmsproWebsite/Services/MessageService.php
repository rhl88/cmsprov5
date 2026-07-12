<?php

namespace App\Apps\CmsproWebsite\Services;

use App\Apps\CmsproWebsite\Models\Message;

class MessageService
{
    /**
     * 获取留言列表（分页）
     */
    public function getList(array $params = []): array
    {
        $query = Message::query();

        if (isset($params['is_read'])) {
            $query->where('is_read', $params['is_read']);
        }
        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }
        if (!empty($params['keyword'])) {
            $keyword = $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', '%' . $keyword . '%')
                  ->orWhere('subject', 'like', '%' . $keyword . '%')
                  ->orWhere('email', 'like', '%' . $keyword . '%');
            });
        }

        $query->orderBy('id', 'desc');

        $perPage = $params['per_page'] ?? 15;
        $list = $query->paginate($perPage);

        return [
            'code' => 0,
            'message' => 'success',
            'data' => $list,
        ];
    }

    /**
     * 获取单条留言
     */
    public function getById(int $id): array
    {
        $message = Message::find($id);
        if (!$message) {
            return ['code' => 50001, 'message' => '留言不存在', 'data' => null];
        }
        return ['code' => 0, 'message' => 'success', 'data' => $message];
    }

    /**
     * 提交留言（前台）
     */
    public function submit(array $data): array
    {
        $message = Message::create([
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'subject' => $data['subject'] ?? '',
            'content' => $data['content'] ?? '',
            'is_read' => 0,
            'status' => 0,
        ]);
        return ['code' => 0, 'message' => '留言提交成功，我们会尽快与您联系', 'data' => $message];
    }

    /**
     * 标记为已读
     */
    public function markAsRead(int $id): array
    {
        $message = Message::find($id);
        if (!$message) {
            return ['code' => 50001, 'message' => '留言不存在', 'data' => null];
        }
        $message->markAsRead();
        return ['code' => 0, 'message' => '操作成功', 'data' => null];
    }

    /**
     * 标记为已处理
     */
    public function markAsProcessed(int $id): array
    {
        $message = Message::find($id);
        if (!$message) {
            return ['code' => 50001, 'message' => '留言不存在', 'data' => null];
        }
        $message->markAsProcessed();
        return ['code' => 0, 'message' => '操作成功', 'data' => null];
    }

    /**
     * 删除留言
     */
    public function delete(int $id): array
    {
        $message = Message::find($id);
        if (!$message) {
            return ['code' => 50001, 'message' => '留言不存在', 'data' => null];
        }
        $message->delete();
        return ['code' => 0, 'message' => '删除成功', 'data' => null];
    }

    /**
     * 批量标记已读
     */
    public function batchMarkRead(array $ids): array
    {
        Message::whereIn('id', $ids)->update(['is_read' => 1, 'update_time' => now()]);
        return ['code' => 0, 'message' => '操作成功', 'data' => null];
    }

    /**
     * 获取未读留言数
     */
    public function getUnreadCount(): int
    {
        return Message::where('is_read', 0)->count();
    }
}
