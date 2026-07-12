<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

use App\Apps\CmsproPetgarden\Models\Points;
use App\Apps\CmsproPetgarden\Models\PointsRecord;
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
     * 获取学生积分概览（学校+家庭双积分）
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $schoolPoints = Points::where('student_id', $student->id)
            ->where('source', 'school')
            ->first();

        $familyPoints = Points::where('student_id', $student->id)
            ->where('source', 'family')
            ->first();

        return response()->json(ApiResponse::success([
            'school_points' => $schoolPoints ? $schoolPoints->points : 0,
            'family_points' => $familyPoints ? $familyPoints->points : 0,
        ]));
    }

    /**
     * 获取学校积分记录
     */
    public function getSchoolRecords(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->pointsService->getPointsRecords($student->id, 'school', $perPage);

        return response()->json(ApiResponse::paginate($records));
    }

    /**
     * 获取家庭积分记录
     */
    public function getFamilyRecords(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->pointsService->getPointsRecords($student->id, 'family', $perPage);

        return response()->json(ApiResponse::paginate($records));
    }
}
