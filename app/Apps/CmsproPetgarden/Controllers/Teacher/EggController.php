<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Models\EggRecord;
use App\Apps\CmsproPetgarden\Models\PetEgg;
use App\Apps\CmsproPetgarden\Models\PetType;
use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class EggController extends Controller
{
    /**
     * 班级彩蛋记录列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        // 验证班级属于当前老师
        $class = $teacher->classes()->find($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $query = EggRecord::with(['student', 'petType'])
            ->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('create_time')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 班级未孵化蛋列表
     */
    public function unhatchedEggs(Request $request)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        if (!$teacher) {
            return response()->json(ApiResponse::error(40003, '未找到老师信息'));
        }

        $classId = $request->input('class_id');
        if (!$classId) {
            return response()->json(ApiResponse::error(40001, '请选择班级'));
        }

        $class = $teacher->classes()->find($classId);
        if (!$class) {
            return response()->json(ApiResponse::error(40301, '无权查看该班级'));
        }

        $eggs = PetEgg::with(['student', 'petType'])
            ->where('status', 'unhatched')
            ->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            })
            ->orderByDesc('create_time')
            ->get();

        return response()->json(ApiResponse::success($eggs));
    }
}
