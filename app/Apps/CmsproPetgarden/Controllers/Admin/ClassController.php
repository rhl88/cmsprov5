<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassModel::with(['grade', 'teacher']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->input('grade_id'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $query->orderBy('id');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:30',
            'grade_id'    => 'required|integer|exists:app_cmspro_petgarden_grades,id',
            'teacher_id'  => 'nullable|integer|exists:app_cmspro_petgarden_teachers,id',
            'slogan'      => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'status'      => 'nullable|integer|in:0,1',
        ]);

        $class = ClassModel::create($data);
        return response()->json(ApiResponse::success($class->load(['grade', 'teacher']), '创建成功'));
    }

    public function show(int $id)
    {
        $class = ClassModel::with(['grade', 'teacher'])->find($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在'));
        }
        return response()->json(ApiResponse::success($class));
    }

    public function update(Request $request, int $id)
    {
        $class = ClassModel::find($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在'));
        }

        $data = $request->validate([
            'name'        => 'required|string|max:30',
            'grade_id'    => 'required|integer|exists:app_cmspro_petgarden_grades,id',
            'teacher_id'  => 'nullable|integer|exists:app_cmspro_petgarden_teachers,id',
            'slogan'      => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'status'      => 'nullable|integer|in:0,1',
        ]);

        $class->update($data);
        return response()->json(ApiResponse::success($class->load(['grade', 'teacher']), '更新成功'));
    }

    public function destroy(int $id)
    {
        $class = ClassModel::find($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在'));
        }

        $class->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $class = ClassModel::find($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $class->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($class, '状态更新成功'));
    }
}
