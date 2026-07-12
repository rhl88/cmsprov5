<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Teacher;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = Teacher::query();

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%")
                  ->orWhere('phone', 'like', "%{$request->input('keyword')}%");
            });
        }

        $query->orderBy('id');

        $perPage = $request->input('per_page', 20);
        $items = $query->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'   => 'required|string|max:30',
            'phone'  => 'nullable|string|max:20',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $teacher = Teacher::create($data);
        return response()->json(ApiResponse::success($teacher, '创建成功'));
    }

    public function show(int $id)
    {
        $teacher = Teacher::find($id);
        if (!$teacher) {
            return response()->json(ApiResponse::error(40401, '老师不存在'));
        }
        return response()->json(ApiResponse::success($teacher));
    }

    public function update(Request $request, int $id)
    {
        $teacher = Teacher::find($id);
        if (!$teacher) {
            return response()->json(ApiResponse::error(40401, '老师不存在'));
        }

        $data = $request->validate([
            'name'   => 'required|string|max:30',
            'phone'  => 'nullable|string|max:20',
            'status' => 'nullable|integer|in:0,1',
        ]);

        $teacher->update($data);
        return response()->json(ApiResponse::success($teacher, '更新成功'));
    }

    public function destroy(int $id)
    {
        $teacher = Teacher::find($id);
        if (!$teacher) {
            return response()->json(ApiResponse::error(40401, '老师不存在'));
        }

        $teacher->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $teacher = Teacher::find($id);
        if (!$teacher) {
            return response()->json(ApiResponse::error(40401, '老师不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $teacher->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($teacher, '状态更新成功'));
    }
}
