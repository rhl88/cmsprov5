<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Institution;
use App\Http\Responses\ApiResponse;

class InstitutionService
{
    public function getList(array $params): array
    {
        $query = Institution::query();

        if (isset($params['type']) && $params['type'] !== '') {
            $query->where('type', $params['type']);
        }

        if (isset($params['region_code']) && $params['region_code'] !== '') {
            $query->where('region_code', $params['region_code']);
        }

        if (isset($params['is_featured']) && $params['is_featured'] !== '') {
            $query->where('is_featured', $params['is_featured']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $keyword = $params['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                  ->orWhere('short_name', 'like', "%{$keyword}%");
            });
        }

        $query->orderBy('sort')->orderBy('id', 'desc');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        return ApiResponse::paginate($items);
    }

    public function getAll(): array
    {
        return Institution::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    public function store(array $data): array
    {
        Institution::fillRegionNames($data);
        $institution = Institution::create($data);
        return ApiResponse::success($institution, '创建成功');
    }

    public function show(int $id): array
    {
        $institution = Institution::with(['departments', 'doctors'])->find($id);
        if (!$institution) {
            return ApiResponse::error(40401, '机构不存在');
        }
        return ApiResponse::success($institution);
    }

    public function update(int $id, array $data): array
    {
        $institution = Institution::find($id);
        if (!$institution) {
            return ApiResponse::error(40401, '机构不存在');
        }

        Institution::fillRegionNames($data);
        $institution->update($data);
        return ApiResponse::success($institution, '更新成功');
    }

    public function destroy(int $id): array
    {
        $institution = Institution::find($id);
        if (!$institution) {
            return ApiResponse::error(40401, '机构不存在');
        }

        if ($institution->departments()->exists()) {
            return ApiResponse::error(40002, '该机构下存在科室，无法删除');
        }

        if ($institution->doctors()->exists()) {
            return ApiResponse::error(40003, '该机构下存在医生，无法删除');
        }

        $institution->delete();
        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $institution = Institution::find($id);
        if (!$institution) {
            return ApiResponse::error(40401, '机构不存在');
        }

        $institution->update(['status' => $status]);
        return ApiResponse::success($institution, '状态更新成功');
    }
}
