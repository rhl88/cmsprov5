<?php

namespace App\Apps\CmsproAppointment\Services;

use App\Apps\CmsproAppointment\Models\Department;
use App\Http\Responses\ApiResponse;

class DepartmentService
{
    public function getList(array $params): array
    {
        $query = Department::with(['institution', 'parent']);

        if (isset($params['institution_id']) && $params['institution_id'] !== '') {
            $query->where('institution_id', $params['institution_id']);
        }

        if (isset($params['parent_id']) && $params['parent_id'] !== '') {
            $query->where('parent_id', $params['parent_id']);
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

    public function getTree(array $params): array
    {
        $query = Department::with('children');

        if (isset($params['institution_id']) && $params['institution_id'] !== '') {
            $query->where('institution_id', $params['institution_id']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $items = $query->where('parent_id', 0)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return $items->toArray();
    }

    public function getAll(): array
    {
        return Department::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->toArray();
    }

    public function store(array $data): array
    {
        $department = Department::create($data);
        return ApiResponse::success($department, '创建成功');
    }

    public function show(int $id): array
    {
        $department = Department::with(['institution', 'parent', 'children'])->find($id);
        if (!$department) {
            return ApiResponse::error(40401, '科室不存在');
        }
        return ApiResponse::success($department);
    }

    public function update(int $id, array $data): array
    {
        $department = Department::find($id);
        if (!$department) {
            return ApiResponse::error(40401, '科室不存在');
        }

        // 防止将自身设为父级
        if (isset($data['parent_id']) && $data['parent_id'] == $id) {
            return ApiResponse::error(40001, '不能将自身设为父级科室');
        }

        $department->update($data);
        return ApiResponse::success($department, '更新成功');
    }

    public function destroy(int $id): array
    {
        $department = Department::find($id);
        if (!$department) {
            return ApiResponse::error(40401, '科室不存在');
        }

        if ($department->children()->exists()) {
            return ApiResponse::error(40002, '该科室下存在子科室，无法删除');
        }

        if ($department->doctorDepartments()->exists()) {
            return ApiResponse::error(40003, '该科室下存在关联医生，无法删除');
        }

        $department->delete();
        return ApiResponse::success(null, '删除成功');
    }

    public function updateStatus(int $id, int $status): array
    {
        $department = Department::find($id);
        if (!$department) {
            return ApiResponse::error(40401, '科室不存在');
        }

        $department->update(['status' => $status]);
        return ApiResponse::success($department, '状态更新成功');
    }
}
