<?php

namespace App\Apps\CmsproPetgarden\Controllers\ParentUser;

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
     * 家庭积分概览（家长关联学生的积分列表）
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();

        $query = Points::with('student')
            ->whereIn('student_id', $studentIds)
            ->where('source', 'family');

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 发放家庭积分
     */
    public function grant(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|integer',
            'rule_id'    => 'required|integer',
        ]);

        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        // 验证学生属于家长
        $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();
        if (!in_array($data['student_id'], $studentIds)) {
            return response()->json(ApiResponse::error(40301, '该学生不在您的关联列表中'));
        }

        try {
            $account = $this->pointsService->grantPointsByRule(
                $data['student_id'],
                $data['rule_id'],
                $parent->id,
                'family'
            );

            return response()->json(ApiResponse::success($account, '积分发放成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 获取关联学生列表
     */
    public function getStudents(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $students = $parent->students()->get();

        return response()->json(ApiResponse::success($students));
    }

    /**
     * 获取家庭积分规则列表
     */
    public function getRules(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $rules = $this->pointsService->getPointsRules('family', $parent->id);

        return response()->json(ApiResponse::success($rules));
    }

    /**
     * 获取家庭积分规则详情
     */
    public function showRule(int $id)
    {
        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'family') {
            return response()->json(ApiResponse::error(40401, '积分规则不存在'));
        }

        return response()->json(ApiResponse::success($rule));
    }

    /**
     * 创建家庭积分规则
     */
    public function storeRule(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'name'        => 'required|string|max:50',
            'type'        => 'required|string|in:add,reduce',
            'points'      => 'required|integer|min:1',
            'experience'  => 'nullable|integer|min:0',
            'happiness'   => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:200',
        ]);

        $data['scope'] = 'family';
        $data['creator_id'] = $parent->id;
        $data['status'] = 1;

        $rule = $this->pointsService->createPointsRule($data);

        return response()->json(ApiResponse::success($rule, '创建成功'));
    }

    /**
     * 更新家庭积分规则
     */
    public function updateRule(Request $request, int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'family' || $rule->creator_id !== $parent->id) {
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
     * 删除家庭积分规则
     */
    public function destroyRule(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $rule = PointsRule::find($id);
        if (!$rule || $rule->scope !== 'family' || $rule->creator_id !== $parent->id) {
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
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        // 验证学生属于家长
        $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();
        if (!in_array($studentId, $studentIds)) {
            return response()->json(ApiResponse::error(40301, '无权查看该学生积分'));
        }

        $perPage = $request->input('per_page', 15);
        $records = $this->pointsService->getPointsRecords($studentId, 'family', $perPage);

        return response()->json(ApiResponse::paginate($records));
    }
}
