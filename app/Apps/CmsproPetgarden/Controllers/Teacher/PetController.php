<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\ClassModel;
use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetType;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Services\PetService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class PetController extends Controller
{
    public function __construct(
        private PetService $petService
    ) {}

    /**
     * 班级宠物列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        // 获取老师所带班级的学生ID
        $studentIds = Student::where('class_id', function ($query) use ($teacher) {
            $query->select('id')
                ->from('app_cmspro_petgarden_classes')
                ->where('teacher_id', $teacher->id);
        })->pluck('id')->toArray();

        $query = Pet::with(['student', 'petType'])
            ->whereIn('student_id', $studentIds)
            ->where('pet_source', 'teacher');

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 宠物详情
     */
    public function show(int $id)
    {
        $pet = $this->petService->getPetDetail($id);

        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        // 验证是否属于老师班级
        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权查看该宠物'));
        }

        return response()->json(ApiResponse::success($pet));
    }

    /**
     * 添加宠物
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id'  => 'required|integer',
            'name'        => 'required|string|max:30',
            'type_id'     => 'required|integer|exists:app_cmspro_petgarden_pet_types,id',
            'image'       => 'nullable|string|max:255',
        ]);

        // 验证学生属于老师班级
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $student = Student::find($data['student_id']);
        if (!$student || !$this->isStudentInTeacherClass($student, $teacher)) {
            return response()->json(ApiResponse::error(40301, '该学生不在您的班级中'));
        }

        $data['pet_source'] = 'teacher';
        $pet = $this->petService->createPet($data);

        return response()->json(ApiResponse::success($pet, '添加成功'));
    }

    /**
     * 批量添加宠物
     */
    public function batchStore(Request $request)
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'integer',
            'name'        => 'required|string|max:30',
            'type_id'     => 'required|integer|exists:app_cmspro_petgarden_pet_types,id',
            'image'       => 'nullable|string|max:255',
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

        $petData = [
            'name' => $data['name'],
            'type_id' => $data['type_id'],
            'image' => $data['image'] ?? null,
            'pet_source' => 'teacher',
        ];

        $pets = $this->petService->batchCreatePets($validStudentIds, $petData);

        return response()->json(ApiResponse::success($pets, '批量添加成功'));
    }

    /**
     * 编辑宠物
     */
    public function update(Request $request, int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权编辑该宠物'));
        }

        $data = $request->validate([
            'name'  => 'sometimes|string|max:30',
            'image' => 'nullable|string|max:255',
        ]);

        $pet = $this->petService->updatePet($id, $data);
        return response()->json(ApiResponse::success($pet, '更新成功'));
    }

    /**
     * 删除宠物
     */
    public function destroy(int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权删除该宠物'));
        }

        $this->petService->deletePet($id);
        return response()->json(ApiResponse::success(null, '删除成功'));
    }

    /**
     * 玩耍
     */
    public function play(int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权操作该宠物'));
        }

        $pet = $this->petService->playWithPet($id);
        return response()->json(ApiResponse::success($pet, '玩耍成功'));
    }

    /**
     * 等级设置
     */
    public function setLevel(Request $request, int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权操作该宠物'));
        }

        $data = $request->validate([
            'level' => 'required|integer|min:1',
        ]);

        $pet = $this->petService->updatePet($id, ['level' => $data['level']]);
        return response()->json(ApiResponse::success($pet, '等级设置成功'));
    }

    /**
     * 使用背包物品
     */
    public function useItem(Request $request, int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权操作该宠物'));
        }

        $data = $request->validate([
            'item_type' => 'required|string|in:food,toy,medicine',
            'value'     => 'nullable|integer|min:0|max:100',
        ]);

        // 根据物品类型更新宠物属性
        $updateData = [];
        switch ($data['item_type']) {
            case 'food':
                $updateData['hunger'] = min(100, $pet->hunger + ($data['value'] ?? 20));
                break;
            case 'toy':
                $updateData['happiness'] = min(100, $pet->happiness + ($data['value'] ?? 20));
                break;
            case 'medicine':
                // 恢复饱食度和心情
                $updateData['hunger'] = min(100, $pet->hunger + 10);
                $updateData['happiness'] = min(100, $pet->happiness + 10);
                break;
        }

        $pet = $this->petService->updatePet($id, $updateData);
        $this->petService->addPetRecord($id, 'use_item', "使用了{$data['item_type']}");

        return response()->json(ApiResponse::success($pet, '使用成功'));
    }

    /**
     * 成长记录
     */
    public function records(int $id, Request $request)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isTeacherPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权查看该宠物记录'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->petService->getPetRecords($id, $perPage);

        return response()->json(ApiResponse::paginate($records));
    }

    /**
     * 验证宠物是否属于老师班级
     */
    private function isTeacherPet(Pet $pet): bool
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());
        if (!$teacher) {
            return false;
        }

        $student = $pet->student;
        if (!$student) {
            return false;
        }

        return $this->isStudentInTeacherClass($student, $teacher);
    }

    /**
     * 验证学生是否在老师班级中
     */
    private function isStudentInTeacherClass(Student $student, $teacher): bool
    {
        return ClassModel::where('id', $student->class_id)
            ->where('teacher_id', $teacher->id)
            ->exists();
    }
}
