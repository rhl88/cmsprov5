<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Software;
use App\Apps\Boxcode\Models\SoftwareTag;
use App\Apps\Boxcode\Models\SoftwareFilterOption;
use Illuminate\Support\Str;

class SoftwareService
{
    public function getList(array $params = []): array
    {
        $query = Software::query()->with(['category', 'developer', 'tags']);

        if (!empty($params['status'])) {
            if ($params['status'] === 'all') {
                // 不加状态过滤
            } else {
                $query->where('status', $params['status']);
            }
        } else {
            $query->where('status', 'approved');
        }

        if (!empty($params['platform'])) {
            $query->where('platform', $params['platform']);
        }

        if (!empty($params['category_id'])) {
            $query->where('category_id', $params['category_id']);
        }

        if (!empty($params['developer_id'])) {
            $query->where('developer_id', $params['developer_id']);
        }

        if (!empty($params['keyword'])) {
            $query->where(function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['keyword']}%")
                  ->orWhere('summary', 'like', "%{$params['keyword']}%");
            });
        }

        if (!empty($params['featured'])) {
            $query->where('featured', 1);
        }

        if (!empty($params['tag_id'])) {
            $query->whereHas('tags', function ($q) use ($params) {
                $q->where('app_boxcode_tags.id', $params['tag_id']);
            });
        }

        // 筛选选项（操作系统/编程语言/数据库等）
        if (!empty($params['filter_option_ids'])) {
            $filterOptionIds = is_array($params['filter_option_ids']) ? $params['filter_option_ids'] : explode(',', $params['filter_option_ids']);
            $query->whereHas('filterOptions', function ($q) use ($filterOptionIds) {
                $q->whereIn('app_boxcode_filter_options.id', $filterOptionIds);
            });
        }

        // 开源许可证筛选
        if (!empty($params['open_source_license'])) {
            $query->where('open_source_license', $params['open_source_license']);
        }

        // 是否有源码（支持 has_source_code=0 筛选）
        if (isset($params['has_source_code']) && $params['has_source_code'] !== '') {
            $query->where('has_source_code', (int)$params['has_source_code']);
        }

        // 提交者筛选
        if (!empty($params['submitter_id'])) {
            $query->where('submitter_id', $params['submitter_id']);
        }

        $sort = $params['sort'] ?? 'default';
        switch ($sort) {
            case 'latest':
                $query->orderBy('create_time', 'desc');
                break;
            case 'popular':
                $query->orderBy('download_count', 'desc');
                break;
            case 'rating':
                $query->orderBy('rating', 'desc');
                break;
            default:
                $query->orderBy('featured', 'desc')
                      ->orderBy('rating', 'desc')
                      ->orderBy('download_count', 'desc')
                      ->orderBy('create_time', 'desc');
                break;
        }

        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        $total = $query->count();
        $items = $query->offset(($page - 1) * $limit)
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

    public function getBySlug(string $slug): array
    {
        $software = Software::where('slug', $slug)
            ->with(['category', 'developer', 'tags', 'filterOptions', 'versions', 'reviews.user'])
            ->first();

        if (!$software) {
            return ['code' => 40001, 'msg' => '软件不存在'];
        }

        return ['code' => 0, 'msg' => 'success', 'data' => $software];
    }

    public function getById(int $id): array
    {
        $software = Software::with(['category', 'developer', 'tags', 'filterOptions', 'versions', 'reviews'])
            ->find($id);

        if (!$software) {
            return ['code' => 40001, 'msg' => '软件不存在'];
        }

        return ['code' => 0, 'msg' => 'success', 'data' => $software];
    }

    public function create(array $data): array
    {
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['name']);
        }

        if (Software::where('slug', $data['slug'])->exists()) {
            return ['code' => 40002, 'msg' => '软件标识已存在'];
        }

        $tagIds = $data['tag_ids'] ?? [];
        $filterOptionIds = $data['filter_option_ids'] ?? [];
        unset($data['tag_ids'], $data['filter_option_ids']);

        $software = Software::create($data);

        if (!empty($tagIds)) {
            $software->tags()->sync($tagIds);
        }
        if (!empty($filterOptionIds)) {
            $software->filterOptions()->sync($filterOptionIds);
        }

        return ['code' => 0, 'msg' => '创建成功', 'data' => $software];
    }

    public function update(int $id, array $data): array
    {
        $software = Software::find($id);
        if (!$software) {
            return ['code' => 40001, 'msg' => '软件不存在'];
        }

        $tagIds = $data['tag_ids'] ?? null;
        $filterOptionIds = $data['filter_option_ids'] ?? null;
        unset($data['tag_ids'], $data['filter_option_ids']);

        $software->update($data);

        if ($tagIds !== null) {
            $software->tags()->sync($tagIds);
        }
        if ($filterOptionIds !== null) {
            $software->filterOptions()->sync($filterOptionIds);
        }

        return ['code' => 0, 'msg' => '更新成功', 'data' => $software->fresh()];
    }

    public function destroy(int $id): array
    {
        $software = Software::find($id);
        if (!$software) {
            return ['code' => 40001, 'msg' => '软件不存在'];
        }

        $software->tags()->sync([]);
        $software->filterOptions()->sync([]);
        $software->versions()->delete();
        $software->reviews()->delete();
        $software->favorites()->delete();
        $software->downloadLogs()->delete();
        $software->reports()->delete();
        $software->delete();

        return ['code' => 0, 'msg' => '删除成功'];
    }

    public function review(int $id, string $status, string $note = ''): array
    {
        $software = Software::find($id);
        if (!$software) {
            return ['code' => 40001, 'msg' => '软件不存在'];
        }

        if (!in_array($status, ['approved', 'rejected', 'delisted'])) {
            return ['code' => 40003, 'msg' => '无效的审核状态'];
        }

        $software->update([
            'status' => $status,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);

        // 通知提交者
        if ($software->submitter_id) {
            $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
            $statusText = ['approved' => '已通过', 'rejected' => '已拒绝', 'delisted' => '已下架'];
            $notificationService->sendToUser(
                $software->submitter_id,
                'review_result',
                '软件审核结果',
                "您提交的软件「{$software->name}」审核{$statusText[$status]}。" . ($note ? "原因：{$note}" : '')
            );
        }

        return ['code' => 0, 'msg' => '审核成功'];
    }

    public function batchReview(array $ids, string $status, string $note = ''): array
    {
        $count = Software::whereIn('id', $ids)->update([
            'status' => $status,
            'review_note' => $note,
            'reviewed_at' => now(),
        ]);

        // 批量通知提交者
        $notificationService = app(\App\Apps\Boxcode\Services\NotificationService::class);
        $statusText = ['approved' => '已通过', 'rejected' => '已拒绝', 'delisted' => '已下架'];
        $softwareList = Software::whereIn('id', $ids)->get();
        foreach ($softwareList as $sw) {
            if ($sw->submitter_id) {
                $notificationService->sendToUser(
                    $sw->submitter_id,
                    'review_result',
                    '软件审核结果',
                    "您提交的软件「{$sw->name}」审核{$statusText[$status]}。" . ($note ? "原因：{$note}" : '')
                );
            }
        }

        return ['code' => 0, 'msg' => "已审核{$count}条记录"];
    }

    public function submit(int $userId, array $data): array
    {
        $data['submitter_id'] = $userId;
        $data['status'] = 'pending';

        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['name']);
        }

        $software = Software::create($data);
        return ['code' => 0, 'msg' => '提交成功，等待审核', 'data' => $software];
    }

    public function getStatusCounts(): array
    {
        $counts = Software::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'code' => 0,
            'msg' => 'success',
            'data' => [
                'pending' => $counts['pending'] ?? 0,
                'approved' => $counts['approved'] ?? 0,
                'rejected' => $counts['rejected'] ?? 0,
                'delisted' => $counts['delisted'] ?? 0,
                'total' => array_sum($counts),
            ],
        ];
    }

    protected function generateSlug(string $name): string
    {
        $slug = Str::slug($name);
        $original = $slug;
        $count = 1;

        while (Software::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $count++;
        }

        return $slug;
    }
}
