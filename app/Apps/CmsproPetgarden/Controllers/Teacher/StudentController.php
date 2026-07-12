<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Apps\CmsproPetgarden\Services\StudentService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function __construct(
        private StudentService $studentService
    ) {}

    /**
     * 班级学生列表
     */
    public function index(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership((int) $classId)) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $students = $this->studentService->getStudentsByClass((int) $classId);
        return response()->json(ApiResponse::success($students));
    }

    /**
     * 学生详情
     */
    public function show(int $id)
    {
        $student = $this->studentService->getStudentDetail($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        if (!$this->verifyClassOwnership($student->class_id)) {
            return response()->json(ApiResponse::error(40301, '无权查看该学生'));
        }

        return response()->json(ApiResponse::success($student));
    }

    /**
     * 添加学生
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id' => 'required|integer',
            'name' => 'required|string|max:30',
            'student_no' => 'nullable|string|max:30',
            'gender' => 'nullable|integer|in:0,1,2',
            'birthday' => 'nullable|date',
        ]);

        if (!$this->verifyClassOwnership($data['class_id'])) {
            return response()->json(ApiResponse::error(40301, '无权在该班级添加学生'));
        }

        $data['status'] = 1;
        $student = $this->studentService->addStudent($data);

        return response()->json(ApiResponse::success($student, '添加成功'));
    }

    /**
     * 更新学生
     */
    public function update(Request $request, int $id)
    {
        $student = Student::find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        if (!$this->verifyClassOwnership($student->class_id)) {
            return response()->json(ApiResponse::error(40301, '无权编辑该学生'));
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:30',
            'student_no' => 'nullable|string|max:30',
            'gender' => 'nullable|integer|in:0,1,2',
            'birthday' => 'nullable|date',
        ]);

        try {
            $student = $this->studentService->updateStudent($id, $data);
            return response()->json(ApiResponse::success($student, '更新成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 删除学生
     */
    public function destroy(int $id)
    {
        $student = Student::find($id);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        if (!$this->verifyClassOwnership($student->class_id)) {
            return response()->json(ApiResponse::error(40301, '无权删除该学生'));
        }

        try {
            $this->studentService->deleteStudent($id);
            return response()->json(ApiResponse::success(null, '删除成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 导出学生CSV
     */
    public function export(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership((int) $classId)) {
            return response()->json(ApiResponse::error(40301, '无权导出该班级'));
        }

        return $this->studentService->exportStudents((int) $classId);
    }

    /**
     * 批量导入学生
     */
    public function import(Request $request)
    {
        $data = $request->validate([
            'class_id' => 'required|integer',
            'students' => 'required|array',
            'students.*.name' => 'required|string|max:30',
            'students.*.student_no' => 'nullable|string|max:30',
            'students.*.gender' => 'nullable|integer|in:0,1,2',
        ]);

        if (!$this->verifyClassOwnership($data['class_id'])) {
            return response()->json(ApiResponse::error(40301, '无权在该班级导入学生'));
        }

        $result = $this->studentService->importStudents($data['class_id'], $data['students']);
        return response()->json(ApiResponse::success($result, '导入完成'));
    }

    /**
     * 验证班级是否属于当前老师
     */
    private function verifyClassOwnership(int $classId): bool
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher) {
            return false;
        }
        return $teacher->classes()->where('id', $classId)->exists();
    }
}
