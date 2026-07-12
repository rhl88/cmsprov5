<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Services\PetService;
use App\Apps\CmsproPetgarden\Services\PetStatusService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class PetController extends Controller
{
    public function __construct(
        private PetService $petService,
        private PetStatusService $petStatusService
    ) {}

    /**
     * 宠物列表（家庭+学校宠物分离显示）
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $schoolPets = Pet::with(['petType'])
            ->where('student_id', $student->id)
            ->where('pet_source', 'teacher')
            ->orderByDesc('id')
            ->get();

        $homePets = Pet::with(['petType'])
            ->where('student_id', $student->id)
            ->where('pet_source', 'student')
            ->orderByDesc('id')
            ->get();

        return response()->json(ApiResponse::success([
            'school_pets' => $schoolPets,
            'home_pets' => $homePets,
        ]));
    }

    /**
     * 宠物详情（含状态/等级/成长记录）
     */
    public function show(int $id, Request $request)
    {
        $pet = $this->petService->getPetDetail($id);

        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        // 验证是否属于当前学生
        if (!$this->isMyPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权查看该宠物'));
        }

        // 计算实时状态信息
        $hungerStatus = $this->petStatusService->getHungerStatus($pet->hunger);
        $happinessStatus = $this->petStatusService->getHappinessStatus($pet->happiness);
        $expInfo = $this->petStatusService->calculateExpInfo($pet->experience);

        $petData = $pet->toArray();
        $petData['hunger_status'] = $hungerStatus;
        $petData['happiness_status'] = $happinessStatus;
        $petData['exp_info'] = $expInfo;

        // 如果请求包含成长记录
        if ($request->input('with_records')) {
            $perPage = $request->input('per_page', 15);
            $petData['records'] = $this->petService->getPetRecords($id, $perPage);
        }

        return response()->json(ApiResponse::success($petData));
    }

    /**
     * 成长记录（分页）
     */
    public function records(int $id, Request $request)
    {
        $pet = Pet::find($id);
        if (!$pet) {
            return response()->json(ApiResponse::error(40401, '宠物不存在'));
        }

        if (!$this->isMyPet($pet)) {
            return response()->json(ApiResponse::error(40301, '无权查看该宠物记录'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->petService->getPetRecords($id, $perPage);

        return response()->json(ApiResponse::paginate($records));
    }

    /**
     * 验证宠物是否属于当前学生
     */
    private function isMyPet(Pet $pet): bool
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());
        if (!$student) {
            return false;
        }

        return $pet->student_id === $student->id;
    }
}
