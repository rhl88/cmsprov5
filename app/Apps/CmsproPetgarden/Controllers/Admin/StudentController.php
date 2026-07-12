<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use App\Apps\CmsproPetgarden\Models\Student;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['classModel']);

        if ($request->filled('status') && $request->input('status') !== '') {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%")
                  ->orWhere('student_no', 'like', "%{$request->input('keyword')}%");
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
            'class_id'   => 'required|integer|exists:app_cmspro_petgarden_classes,id',
            'name'       => 'required|string|max:30',
            'student_no' => 'nullable|string|max:30',
            'gender'     => 'nullable|integer|in:0,1,2',
            'birthday'   => 'nullable|date',
            'status'     => 'nullable|integer|in:0,1',
        ]);

        $student = Student::create($data);
        return response()->json(ApiResponse::success($student->load('classModel'), '创建成功'));
    }

    public function show(int $id)
    {
        $student = Student::with(['classModel', 'parents'])->find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }
        return response()->json(ApiResponse::success($student));
    }

    public function update(Request $request, int $id)
    {
        $student = Student::find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        $data = $request->validate([
            'class_id'   => 'required|integer|exists:app_cmspro_petgarden_classes,id',
            'name'       => 'required|string|max:30',
            'student_no' => 'nullable|string|max:30',
            'gender'     => 'nullable|integer|in:0,1,2',
            'birthday'   => 'nullable|date',
            'status'     => 'nullable|integer|in:0,1',
        ]);

        $student->update($data);
        return response()->json(ApiResponse::success($student->load('classModel'), '更新成功'));
    }

    public function destroy(int $id)
    {
        $student = Student::find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        $student->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $student = Student::find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        $data = $request->validate([
            'status' => 'required|integer|in:0,1',
        ]);

        $student->update(['status' => $data['status']]);
        return response()->json(ApiResponse::success($student, '状态更新成功'));
    }
}
