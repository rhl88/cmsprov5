<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Review;
use App\Apps\Boxcode\Models\Software;

class ReviewService
{
    public function getList(array $params = []): array
    {
        $query = Review::query();

        if (!empty($params['software_id'])) {
            $query->where('software_id', $params['software_id']);
        }

        $page = $params['page'] ?? 1;
        $limit = $params['limit'] ?? 20;

        $total = $query->count();
        $items = $query->with(['software', 'user'])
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

    public function store(int $userId, string $userName, array $data): array
    {
        $existing = Review::where('software_id', $data['software_id'])
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            return ['code' => 40501, 'msg' => '您已评论过该软件'];
        }

        $data['user_id'] = $userId;
        $data['user_name'] = $userName;
        $review = Review::create($data);

        $this->updateSoftwareRating($data['software_id']);

        return ['code' => 0, 'msg' => '评论成功', 'data' => $review];
    }

    public function destroy(int $id): array
    {
        $review = Review::find($id);
        if (!$review) {
            return ['code' => 40502, 'msg' => '评论不存在'];
        }

        $softwareId = $review->software_id;
        $review->delete();

        $this->updateSoftwareRating($softwareId);

        return ['code' => 0, 'msg' => '删除成功'];
    }

    protected function updateSoftwareRating(int $softwareId): void
    {
        $stats = Review::where('software_id', $softwareId)
            ->selectRaw('COUNT(*) as count, AVG(rating) as avg_rating')
            ->first();

        Software::where('id', $softwareId)->update([
            'rating' => $stats->avg_rating ? round($stats->avg_rating, 2) : 0,
            'rating_count' => $stats->count,
        ]);
    }
}
