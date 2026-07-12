<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\ClassGroup;
use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Apps\CmsproPetgarden\Models\Grade;
use App\Apps\CmsproPetgarden\Models\ParentModel;
use App\Apps\CmsproPetgarden\Models\ParentStudent;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClassController extends Controller
{
    /**
     * 班级列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $query = ClassModel::with('grade')
            ->where('teacher_id', $teacher->id);

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        // 附加学生数量
        $items->through(function ($class) {
            $class->student_count = Student::where('class_id', $class->id)->count();
            return $class;
        });

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 班级详情
     */
    public function show(int $id)
    {
        $class = $this->getTeacherClass($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $class->load('grade', 'classGroups');
        $class->student_count = Student::where('class_id', $id)->count();

        return response()->json(ApiResponse::success($class));
    }

    /**
     * 创建班级
     */
    public function store(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:50',
            'grade_id' => 'required|integer|exists:app_cmspro_petgarden_grades,id',
            'slogan' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:500',
        ]);

        $data['teacher_id'] = $teacher->id;
        $data['status'] = 1;
        $class = ClassModel::create($data);

        return response()->json(ApiResponse::success($class, '创建成功'));
    }

    /**
     * 更新班级
     */
    public function update(Request $request, int $id)
    {
        $class = $this->getTeacherClass($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:50',
            'grade_id' => 'nullable|integer|exists:app_cmspro_petgarden_grades,id',
            'slogan' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:500',
        ]);

        $class->update($data);
        return response()->json(ApiResponse::success($class, '更新成功'));
    }

    /**
     * 删除班级
     */
    public function destroy(int $id)
    {
        $class = $this->getTeacherClass($id);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $studentCount = Student::where('class_id', $id)->count();
        if ($studentCount > 0) {
            return response()->json(ApiResponse::error(40001, '班级下还有学生，无法删除'));
        }

        $class->delete();
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 班级分组列表
     */
    public function groups(int $classId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $groups = ClassGroup::where('class_id', $classId)->orderBy('id')->get();
        return response()->json(ApiResponse::success($groups));
    }

    /**
     * 添加分组
     */
    public function storeGroup(Request $request, int $classId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:30',
        ]);

        $exists = ClassGroup::where('class_id', $classId)
            ->where('name', $data['name'])
            ->exists();
        if ($exists) {
            return response()->json(ApiResponse::error(40001, '分组名称已存在'));
        }

        $group = ClassGroup::create([
            'class_id' => $classId,
            'name' => $data['name'],
        ]);

        return response()->json(ApiResponse::success($group, '分组添加成功'));
    }

    /**
     * 更新分组
     */
    public function updateGroup(Request $request, int $classId, int $groupId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $group = ClassGroup::where('class_id', $classId)->find($groupId);
        if (!$group) {
            return response()->json(ApiResponse::error(40401, '分组不存在'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:30',
        ]);

        $group->update($data);
        return response()->json(ApiResponse::success($group, '分组更新成功'));
    }

    /**
     * 删除分组
     */
    public function destroyGroup(int $classId, int $groupId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $group = ClassGroup::where('class_id', $classId)->find($groupId);
        if (!$group) {
            return response()->json(ApiResponse::error(40401, '分组不存在'));
        }

        $group->delete();
        return response()->json(ApiResponse::success(null, '分组删除成功'));
    }

    /**
     * 班级家长列表
     */
    public function parents(int $classId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $studentIds = Student::where('class_id', $classId)->pluck('id')->toArray();
        $parentIds = ParentStudent::whereIn('student_id', $studentIds)->pluck('parent_id')->unique()->toArray();

        $parents = ParentModel::with(['students' => function ($q) use ($studentIds) {
            $q->whereIn('app_cmspro_petgarden_students.id', $studentIds);
        }])->whereIn('id', $parentIds)->get();

        return response()->json(ApiResponse::success($parents));
    }

    /**
     * 导入学生家长
     */
    public function importParents(Request $request, int $classId)
    {
        $class = $this->getTeacherClass($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40401, '班级不存在或无权访问'));
        }

        $data = $request->validate([
            'parents' => 'required|array',
            'parents.*.name' => 'required|string|max:30',
            'parents.*.phone' => 'nullable|string|max:20',
            'parents.*.student_name' => 'nullable|string|max:30',
        ]);

        $studentMap = Student::where('class_id', $classId)
            ->pluck('id', 'name')
            ->toArray();

        $importCount = 0;
        $skipped = [];

        DB::transaction(function () use ($data, $studentMap, $classId, &$importCount, &$skipped) {
            foreach ($data['parents'] as $parentData) {
                $studentName = $parentData['student_name'] ?? '';
                if (!empty($studentName) && !isset($studentMap[$studentName])) {
                    $skipped[] = [
                        'name' => $parentData['name'],
                        'reason' => '学生不在当前班级',
                    ];
                    continue;
                }

                // 创建或查找家长
                $parent = ParentModel::create([
                    'name' => $parentData['name'],
                    'phone' => $parentData['phone'] ?? null,
                    'status' => 1,
                ]);

                // 绑定学生
                if (!empty($studentName) && isset($studentMap[$studentName])) {
                    ParentStudent::firstOrCreate([
                        'parent_id' => $parent->id,
                        'student_id' => $studentMap[$studentName],
                    ]);
                }

                $importCount++;
            }
        });

        return response()->json(ApiResponse::success([
            'imported' => $importCount,
            'skipped' => count($skipped),
            'skipped_parents' => $skipped,
        ], '导入完成'));
    }

    /**
     * 获取年级列表（用于班级表单）
     */
    public function grades()
    {
        $grades = Grade::where('status', 1)->orderBy('sort')->orderBy('id')->get();
        return response()->json(ApiResponse::success($grades));
    }

    /**
     * 验证班级属于当前老师
     */
    private function getTeacherClass(int $classId): ?ClassModel
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher) {
            return null;
        }
        return ClassModel::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->first();
    }
}
