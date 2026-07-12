<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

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
     * 获取学生任务列表
     */
    public function index(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $status = $request->input('status');
        $items = $this->taskService->getStudentTasks($student->id, $status);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 获取可领取的任务列表（家长发布且可见的任务）
     */
    public function availableTasks(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        // 获取关联的家长ID列表
        $parentIds = $student->parents()->pluck('app_cmspro_petgarden_parents.id')->toArray();

        $query = \App\Apps\CmsproPetgarden\Models\Task::with(['category', 'reward', 'rewardLadders'])
            ->where('status', 1)
            ->where(function ($q) use ($student) {
                $q->whereNull('visible_students')
                    ->orWhereJsonContains('visible_students', 'all')
                    ->orWhereJsonContains('visible_students', (string) $student->id)
                    ->orWhereJsonContains('visible_students', $student->id);
            });

        if (!empty($parentIds)) {
            $query->whereIn('parent_id', $parentIds);
        }

        $perPage = $request->input('per_page', 20);
        $items = $query->orderByDesc('id')->paginate($perPage);

        return response()->json(ApiResponse::paginate($items));
    }

    /**
     * 领取任务
     */
    public function claim(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'task_id' => 'required|integer',
        ]);

        try {
            $assignment = $this->taskService->claimTask($data['task_id'], $student->id);

            return response()->json(ApiResponse::success($assignment, '任务领取成功'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 开始执行任务
     */
    public function start(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'assignment_id' => 'required|integer',
        ]);

        try {
            $assignment = $this->taskService->startTask($data['assignment_id']);

            // 验证任务属于该学生
            if ($assignment->student_id !== $student->id) {
                return response()->json(ApiResponse::error(40301, '无权操作该任务'));
            }

            return response()->json(ApiResponse::success($assignment, '任务已开始执行'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 提交完成任务
     */
    public function complete(Request $request)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        if (!$student) {
            return response()->json(ApiResponse::error(40003, '未找到学生信息'));
        }

        $data = $request->validate([
            'assignment_id' => 'required|integer',
        ]);

        try {
            $assignment = \App\Apps\CmsproPetgarden\Models\TaskAssignment::find($data['assignment_id']);

            if (!$assignment || $assignment->student_id !== $student->id) {
                return response()->json(ApiResponse::error(40301, '无权操作该任务'));
            }

            $completion = $this->taskService->completeTask($data['assignment_id']);

            return response()->json(ApiResponse::success($completion, '任务已提交，等待审核'));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(50001, $e->getMessage()));
        }
    }

    /**
     * 获取任务详情
     */
    public function show(int $id)
    {
        try {
            $task = $this->taskService->getTask($id);

            return response()->json(ApiResponse::success($task));
        } catch (\Exception $e) {
            return response()->json(ApiResponse::error(40401, '任务不存在'));
        }
    }
}
