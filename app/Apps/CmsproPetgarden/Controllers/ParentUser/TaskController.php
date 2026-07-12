<?php

namespace App\Apps\CmsproPetgarden\Controllers\ParentUser;

use App\Apps\CmsproPetgarden\Services\RoleService;
use App\Apps\CmsproPetgarden\Services\TaskService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function __construct(
        private TaskService $taskService
    ) {}

    /**
     * 获取任务列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $filters = [
            'status' => $request->input('status'),
            'category_id' => $request->input('category_id'),
            'cycle_type' => $request->input('cycle_type'),
            'per_page' => $request->input('per_page', 20),
        ];

        $items = $this->taskService->getTasks($parent->id, $filters);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 获取任务详情
     */
    public function show(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        try {
            $task = $this->taskService->getTask($id);

            if ($task->parent_id !== $parent->id) {
                return response()->json(ApiResponse::error(40301, '无权查看该任务'));
            }

            return response()->json(ApiResponse::success($task));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }
    }

    /**
     * 创建任务
     */
    public function store(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'category_id' => 'nullable|integer',
            'image_url' => 'nullable|string|max:500',
            'cycle_type' => 'required|string|in:once,daily,daily_multi,weekly,monthly',
            'cycle_details' => 'nullable|array',
            'base_duration' => 'nullable|integer|min:0',
            'visible_students' => 'nullable|array',
            'limit_enabled' => 'nullable|integer|in:0,1',
            'max_claim_count' => 'nullable|integer|min:0',
            'reward' => 'nullable|array',
            'reward.points' => 'nullable|integer|min:0',
            'reward.experience' => 'nullable|integer|min:0',
            'reward.happiness' => 'nullable|integer|min:0',
            'ladders' => 'nullable|array',
            'ladders.*.min_time' => 'required_with:ladders|integer|min:0',
            'ladders.*.max_time' => 'nullable|integer|min:0',
            'ladders.*.points' => 'required_with:ladders|integer|min:0',
        ]);

        $data['parent_id'] = $parent->id;
        $data['status'] = $data['status'] ?? 1;

        try {
            $task = $this->taskService->createTask($data);

            return response()->json(ApiResponse::success($task, '任务创建成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 更新任务
     */
    public function update(Request $request, int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:100',
            'description' => 'nullable|string',
            'category_id' => 'nullable|integer',
            'image_url' => 'nullable|string|max:500',
            'cycle_type' => 'sometimes|string|in:once,daily,daily_multi,weekly,monthly',
            'cycle_details' => 'nullable|array',
            'base_duration' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|in:0,1',
            'visible_students' => 'nullable|array',
            'limit_enabled' => 'nullable|integer|in:0,1',
            'max_claim_count' => 'nullable|integer|min:0',
            'reward' => 'nullable|array',
            'reward.points' => 'nullable|integer|min:0',
            'reward.experience' => 'nullable|integer|min:0',
            'reward.happiness' => 'nullable|integer|min:0',
            'ladders' => 'nullable|array',
            'ladders.*.min_time' => 'required_with:ladders|integer|min:0',
            'ladders.*.max_time' => 'nullable|integer|min:0',
            'ladders.*.points' => 'required_with:ladders|integer|min:0',
        ]);

        try {
            $task = $this->taskService->getTask($id);

            if ($task->parent_id !== $parent->id) {
                return response()->json(ApiResponse::error(40301, '无权编辑该任务'));
            }

            $task = $this->taskService->updateTask($id, $data);

            return response()->json(ApiResponse::success($task, '任务更新成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 删除任务
     */
    public function destroy(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        try {
            $task = $this->taskService->getTask($id);

            if ($task->parent_id !== $parent->id) {
                return response()->json(ApiResponse::error(40301, '无权删除该任务'));
            }

            $this->taskService->deleteTask($id);

            return response()->json(ApiResponse::success(null, '任务删除成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 分配任务给学生
     */
    public function assign(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'task_id' => 'required|integer',
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer',
        ]);

        // 验证任务属于该家长
        try {
            $task = $this->taskService->getTask($data['task_id']);

            if ($task->parent_id !== $parent->id) {
                return response()->json(ApiResponse::error(40301, '无权分配该任务'));
            }

            // 验证学生属于该家长
            $studentIds = $parent->students()->pluck('app_cmspro_petgarden_students.id')->toArray();
            $validStudentIds = array_intersect($data['student_ids'], $studentIds);

            if (empty($validStudentIds)) {
                return response()->json(ApiResponse::error(40301, '无权分配给这些学生'));
            }

            $assignments = $this->taskService->assignTask($data['task_id'], $validStudentIds);

            return response()->json(ApiResponse::success($assignments, '任务分配成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 审核任务完成
     */
    public function reviewCompletion(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'completion_id' => 'required|integer',
            'status' => 'required|string|in:approved,rejected',
        ]);

        try {
            $completion = $this->taskService->reviewCompletion(
                $data['completion_id'],
                $data['status'],
                $parent->id
            );

            return response()->json(ApiResponse::success($completion, '审核成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 获取待审核列表
     */
    public function pendingReviews(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $items = $this->taskService->getPendingReviews($parent->id);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 获取分类列表
     */
    public function getCategories(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $categories = $this->taskService->getCategories($parent->id);

        return response()->json(ApiResponse::success($categories));
    }

    /**
     * 创建分类
     */
    public function storeCategory(Request $request)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:50',
        ]);

        $data['parent_id'] = $parent->id;

        $category = $this->taskService->createCategory($data);

        return response()->json(ApiResponse::success($category, '分类创建成功'));
    }

    /**
     * 更新分类
     */
    public function updateCategory(Request $request, int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        $data = $request->validate([
            'name' => 'required|string|max:50',
        ]);

        try {
            $category = $this->taskService->updateCategory($id, $data);

            return response()->json(ApiResponse::success($category, '分类更新成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 删除分类
     */
    public function destroyCategory(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        if (!$parent) {
            return response()->json(ApiResponse::error(40003, '未找到家长信息'));
        }

        try {
            $this->taskService->deleteCategory($id);

            return response()->json(ApiResponse::success(null, '分类删除成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 计算奖励积分
     */
    public function calculateReward(Request $request)
    {
        $data = $request->validate([
            'task_id' => 'required|integer',
            'completion_time' => 'required|integer|min:0',
        ]);

        $points = $this->taskService->calculateReward($data['task_id'], $data['completion_time']);

        return response()->json(ApiResponse::success(['points' => $points]));
    }
}
