<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

use App\Apps\CmsproPetgarden\Services\EggService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class EggController extends Controller
{
    public function __construct(
        private EggService $eggService
    ) {}

    /**
     * 彩蛋乐园首页数据
     */
    public function index()
    {
        $student = $this->getCurrentStudent();
        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $remaining = $this->eggService->getDailyTapCount($student->id);
        $records = $this->eggService->getEggRecords($student->id, 10);
        $unhatchedEggs = $this->eggService->getUnhatchedEggs($student->id);

        return response()->json(ApiResponse::success([
            'remaining_taps' => $remaining,
            'records' => $records->items(),
            'unhatched_eggs' => $unhatchedEggs,
        ]));
    }

    /**
     * 敲彩蛋
     */
    public function tap()
    {
        $student = $this->getCurrentStudent();
        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        try {
            $record = $this->eggService->tapEgg($student->id);
            $remaining = $this->eggService->getDailyTapCount($student->id);

            return response()->json(ApiResponse::success([
                'record' => $record->load('petType'),
                'remaining_taps' => $remaining,
            ], '敲蛋成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 选择宠物蛋
     */
    public function select(Request $request)
    {
        $student = $this->getCurrentStudent();
        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'egg_record_id' => 'required|integer',
            'pet_type_id' => 'required|integer',
        ]);

        try {
            $egg = $this->eggService->selectEgg($data['egg_record_id'], $data['pet_type_id']);
            return response()->json(ApiResponse::success($egg->load('petType'), '选择成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 孵化宠物蛋
     */
    public function hatch(Request $request)
    {
        $student = $this->getCurrentStudent();
        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'egg_id' => 'required|integer',
            'pet_name' => 'required|string|max:30',
        ]);

        try {
            $pet = $this->eggService->hatchEgg($data['egg_id'], $data['pet_name']);
            return response()->json(ApiResponse::success($pet->load('petType'), '孵化成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40001, $e->getMessage()));
        }
    }

    /**
     * 获取当前学生
     */
    private function getCurrentStudent()
    {
        $roleService = app(RoleService::class);
        return $roleService->getStudentByUserId(Auth::id());
    }
}
