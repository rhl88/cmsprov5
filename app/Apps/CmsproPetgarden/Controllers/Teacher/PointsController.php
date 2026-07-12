<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Apps\CmsproPetgarden\Models\Points;
use App\Apps\CmsproPetgarden\Models\PointsRule;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Services\PointsService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class PointsController extends Controller
{
    public function __construct(
        private PointsService $pointsService
    ) {}

    /**
     * 班级学生积分列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $studentIds = Student::where('class_id', function ($query) use ($teacher) {
            $query->select('id')
                ->from('app_cmspro_petgarden_classes')
                ->where('teacher_id', $teacher->id);
        })->pluck('id')->toArray();

        $query = Points::with('student')
            ->whereIn('student_id', $studentIds)
            ->where('source', 'school');

        if ($request->filled('keyword')) {
            $query->whereHas('student', function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%");
            });
        }

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 发放学校积分
     */
    public function grant(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|integer',
            'rule_id'    => 'required|integer',
        ]);

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        // 验证学生属于老师班级
        $student = Student::find($data['student_id']);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        $inClass = ClassModel::where('id', $student->class_id)
            ->where('teacher_id', $teacher->id)
            ->exists();

        if (!$inClass) {
            return response()->json(ApiResponse::error(40301, '该学生不在您的班级中'));
        }

        try {
            $account = $this->pointsService->grantPointsByRule(
                $data['student_id'],
                $data['rule_id'],
                $teacher->id,
                'school'
            );

            return response()->json(ApiResponse::success($account, '积分发放成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 批量发放学校积分
     */
    public function batchGrant(Request $request)
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer',
            'rule_id'      => 'required|integer',
        ]);

        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        // 过滤出属于老师班级的学生
        $validStudentIds = Student::whereIn('id', $data['student_ids'])
            ->where('class_id', function ($query) use ($teacher) {
                $query->select('id')
                    ->from('app_cmspro_petgarden_classes')
                    ->where('teacher_id', $teacher->id);
            })->pluck('id')->toArray();

        if (empty($validStudentIds)) {
            return response()->json(ApiResponse::error(40001, '没有有效的学生'));
        }

        $successCount = 0;
        $errors = [];

        foreach ($validStudentIds as $studentId) {
            try {
                $this->pointsService->grantPointsByRule(
                    $studentId,
                    $data['rule_id'],
                    $teacher->id,
                    'school'
                );
                $successCount++;
            } catch (\Exception $e) {
                $errors[] = "学生ID {$studentId}: {$e->getMessage()}";
            }
        }

        $message = "成功发放给 {$successCount} 名学生";
        if (!empty($errors)) {
            $message .= '，部分失败：' . implode('; ', $errors);
        }

        return response()->json(ApiResponse::success(['success_count' => $successCount], $message));
    }

    /**
     * 获取班级学生列表（含积分信息）
     */
    public function getStudents(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $query = Student::where('class_id', function ($q) use ($teacher) {
            $q->select('id')
                ->from('app_cmspro_petgarden_classes')
                ->where('teacher_id', $teacher->id);
        });

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $students = $query->get();

        return response()->json(ApiResponse::success($students));
    }

    /**
     * 获取学校积分规则列表
     */
    public function getRules(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $rules = $this->pointsService->getPointsRules('school', $teacher->id);

        return response()->json(ApiResponse::success($rules));
    }

    /**
     * 创建学校积分规则
     */
    public function storeRule(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'name'        => 'required|string|max:50',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'experience'  => 'nullable|integer|min:0',
            'happiness'   => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
        ]);

        $data['scope'] = 'school';
        $data['creator_id'] = $teacher->id;
        $data['status'] = 1;

        $rule = $this->pointsService->createPointsRule($data);

        return response()->json(ApiResponse::success($rule, '创建成功'));
    }

    /**
     * 获取学校积分规则详情
     */
    public function showRule(int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'school') {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        return response()->json(ApiResponse::success($rule));
    }

    /**
     * 更新学校积分规则
     */
    public function updateRule(Request $request, int $id)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'school' || $rule->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权编辑该规则'));
        }

        $data = $request->validate([
            'name'        => 'required|string|max:50',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'experience'  => 'nullable|integer|min:0',
            'happiness'   => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
        ]);

        $rule = $this->pointsService->updatePointsRule($id, $data);

        return response()->json(ApiResponse::success($rule, '更新成功'));
    }

    /**
     * 删除学校积分规则
     */
    public function destroyRule(int $id)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'school' || $rule->creator_id !== $teacher->id) {
            return response()->json(ApiResponse::error(40301, '无权删除该规则'));
        }

        $this->pointsService->deletePointsRule($id);

        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 获取学生积分记录
     */
    public function getRecords(Request $request, int $studentId)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        // 验证学生属于老师班级
        $student = Student::find($studentId);
        if (!$student) {
            return response()->json(ApiResponse::error(40401, '学生不存在'));
        }

        $inClass = ClassModel::where('id', $student->class_id)
            ->where('teacher_id', $teacher->id)
            ->exists();

        if (!$inClass) {
            return response()->json(ApiResponse::error(40301, '无权查看该学生积分'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->pointsService->getPointsRecords($studentId, 'school', $perPage);

        return response()->json(ApiResponse::paginate($records));
    }
}
