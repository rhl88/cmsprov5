<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Disease;
use App\Http\Responses\ApiResponse;

class DiseaseService
{
    public function getList(array $params): array
    {
        $query = Disease::with('institution');

        if (isset($params['institution_id']) && $params['institution_id'] !== '') {
            $query->where('institution_id', $params['institution_id']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $keyword = $params['keyword'];
            $query->where('name', 'like', "%{$keyword}%");
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        return ApiResponse::paginate($items);
    }

    public function getAll(): array
    {
        return Disease::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    public function store(array $data): array
    {
        $disease = Disease::create($data);
        return ApiResponse::success($disease, '创建成功');
    }

    public function show(int $id): array
    {
        $disease = Disease::with('institution')->find($id);
        if (!$disease) {
            return ApiResponse::error(40401, '疾病不存在');
        }
        return ApiResponse::success($disease);
    }

    public function update(int $id, array $data): array
    {
        $disease = Disease::find($id);
        if (!$disease) {
            return ApiResponse::error(40401, '疾病不存在');
        }

        $disease->update($data);
        return ApiResponse::success($disease, '更新成功');
    }

    public function destroy(int $id): array
    {
        $disease = Disease::find($id);
        if (!$disease) {
            return ApiResponse::error(40401, '疾病不存在');
        }

        $disease->delete();
        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $disease = Disease::find($id);
        if (!$disease) {
            return ApiResponse::error(40401, '疾病不存在');
        }

        $disease->update(['status' => $status]);
        return ApiResponse::success($disease, '状态更新成功');
    }
}
