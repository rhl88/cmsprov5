<?php

namespace App\Apps\CmsproPetgarden\Controllers\ParentUser;

use App\Apps\CmsproPetgarden\Models\Pet;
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
     * 家庭宠物列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        // 获取家长关联的学生ID
        $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();

        $query = Pet::with(['student', 'petType'])
            ->whereIn('student_id', $studentIds)
            ->where('pet_source', 'student');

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

        if (!$this->isParentPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权查看该宠物'));
        }

        return response()->json(ApiResponse::success($pet));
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

        if (!$this->isParentPet($pet)) {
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
     * 玩耍
     */
    public function play(int $id)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isParentPet($pet)) {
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

        if (!$this->isParentPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权操作该宠物'));
        }

        $data = $request->validate([
            'level' => 'required|integer|min:1',
        ]);

        $pet = $this->petService->updatePet($id, ['level' => $data['level']]);
        return response()->json(ApiResponse::success($pet, '等级设置成功'));
    }

    /**
     * 验证宠物是否属于家长的孩子
     */
    private function isParentPet(Pet $pet): bool
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());
        if (!$parent) {
            return false;
        }

        $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();

        return in_array($pet->student_id, $studentIds) && $pet->pet_source === 'student';
    }
}
