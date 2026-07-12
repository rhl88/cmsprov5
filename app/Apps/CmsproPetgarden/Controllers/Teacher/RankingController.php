<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Services\RankingService;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class RankingController extends Controller
{
    public function __construct(
        private RankingService $rankingService
    ) {}

    /**
     * 积分排行榜
     */
    public function points(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership($classId)) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $limit = $request->input('limit', 10);
        $data = $this->rankingService->getPointsRanking($classId, $limit);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 勋章排行榜
     */
    public function medals(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership($classId)) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $limit = $request->input('limit', 10);
        $data = $this->rankingService->getMedalsRanking($classId, $limit);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 宠物等级排行榜
     */
    public function petLevel(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership($classId)) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $limit = $request->input('limit', 10);
        $data = $this->rankingService->getPetLevelRanking($classId, $limit);

        return response()->json(ApiResponse::success($data));
    }

    /**
     * 宠物亲和度排行榜
     */
    public function petHappiness(Request $request)
    {
        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        if (!$this->verifyClassOwnership($classId)) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $limit = $request->input('limit', 10);
        $data = $this->rankingService->getPetHappinessRanking($classId, $limit);

        return response()->json(ApiResponse::success($data));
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
