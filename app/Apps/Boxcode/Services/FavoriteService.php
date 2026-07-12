<?php

namespace App\Apps\Boxcode\Services;

use App\Apps\Boxcode\Models\Favorite;
use App\Apps\Boxcode\Models\Software;

class FavoriteService
{
    public function index(int $userId, array $params = []): array
    {
        $query = Favorite::where('user_id', $userId)->with('software');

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

    public function store(int $userId, int $softwareId): array
    {
        $software = Software::find($softwareId);
        if (!$software) {
            return ['code' => 40801, 'msg' => '软件不存在'];
        }

        $existing = Favorite::where('user_id', $userId)
            ->where('software_id', $softwareId)
            ->first();

        if ($existing) {
            return ['code' => 40802, 'msg' => '已收藏过该软件'];
        }

        Favorite::create([
            'user_id' => $userId,
            'software_id' => $softwareId,
        ]);

        Software::where('id', $softwareId)->increment('favorite_count');

        return ['code' => 0, 'msg' => '收藏成功'];
    }

    public function destroy(int $userId, int $softwareId): array
    {
        $favorite = Favorite::where('user_id', $userId)
            ->where('software_id', $softwareId)
            ->first();

        if (!$favorite) {
            return ['code' => 40803, 'msg' => '未收藏该软件'];
        }

        $favorite->delete();
        Software::where('id', $softwareId)->decrement('favorite_count');

        return ['code' => 0, 'msg' => '取消收藏成功'];
    }
}
