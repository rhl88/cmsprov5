<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Developer;
use Illuminate\Support\Str;

class DeveloperService
{
    public function getList(array $params = []): array
    {
        $query = Developer::query();

        if (!empty($params['status'])) {
            $query->where('status', $params['status']);
        }

        if (!empty($params['keyword'])) {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        $total = $query->count();
        $items = $query->orderBy('id', 'desc')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items->each(function ($dev) {
            $dev->software_count = $dev->software()->count();
        });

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
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (Developer::where('slug', $data['slug'])->exists()) {
            return ['code' => 40301, 'msg' => '开发者标识已存在'];
        }

        $developer = Developer::create($data);
        return ['code' => 0, 'msg' => '创建成功', 'data' => $developer];
    }

    public function update(int $id, array $data): array
    {
        $developer = Developer::find($id);
        if (!$developer) {
            return ['code' => 40302, 'msg' => '开发者不存在'];
        }

        $developer->update($data);
        return ['code' => 0, 'msg' => '更新成功', 'data' => $developer];
    }

    public function destroy(int $id): array
    {
        $developer = Developer::find($id);
        if (!$developer) {
            return ['code' => 40302, 'msg' => '开发者不存在'];
        }

        if ($developer->software()->exists()) {
            return ['code' => 40303, 'msg' => '该开发者下有软件，无法删除'];
        }

        $developer->delete();
        return ['code' => 0, 'msg' => '删除成功'];
    }

    public function review(int $id, string $status, string $note = ''): array
    {
        $developer = Developer::find($id);
        if (!$developer) {
            return ['code' => 40302, 'msg' => '开发者不存在'];
        }

        if (!in_array($status, ['approved', 'rejected'])) {
            return ['code' => 40304, 'msg' => '无效的审核状态'];
        }

        $developer->update(['status' => $status]);

        // 通知申请者
        if ($developer->user_id) {
            $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
            $statusText = ['approved' => '已通过', 'rejected' => '已拒绝'];
            $notificationService->sendToUser(
                $developer->user_id,
                'developer_audit',
                '开发者审核结果',
                "您的开发者申请「{$developer->name}」审核{$statusText[$status]}。"
            );
        }

        return ['code' => 0, 'msg' => '审核成功'];
    }

    public function apply(int $userId, array $data): array
    {
        if (Developer::where('user_id', $userId)->exists()) {
            return ['code' => 40305, 'msg' => '您已申请过开发者'];
        }

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $data['user_id'] = $userId;
        $data['status'] = 'pending';

        $developer = Developer::create($data);
        return ['code' => 0, 'msg' => '申请已提交，等待审核', 'data' => $developer];
    }
}
