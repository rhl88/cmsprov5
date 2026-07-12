<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\Task;
use App\Apps\CmsproPetgarden\Models\TaskAssignment;
use App\Apps\CmsproPetgarden\Models\TaskCategory;
use App\Apps\CmsproPetgarden\Models\TaskCompletion;
use App\Apps\CmsproPetgarden\Models\TaskReward;
use App\Apps\CmsproPetgarden\Models\TaskRewardLadder;
use Illuminate\Support\Facades\DB;

/**
 * 任务服务
 * 封装家庭任务的CRUD、分配、领取、执行、完成、审核、奖励计算等业务逻辑
 */
class TaskService
{
    public function __construct(
        private PointsService $pointsService,
        private PetService $petService,
        private PetStatusService $petStatusService
    ) {}

    /**
     * 获取分类列表
     *
     * @param int $parentId 家长ID（作为上级分类ID筛选）
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getCategories(int $parentId)
    {
        return TaskCategory::where('parent_id', $parentId)
            ->orderByDesc('id')
            ->get();
    }

    /**
     * 创建分类
     *
     * @param array $data 分类数据
     * @return TaskCategory
     */
    public function createCategory(array $data): TaskCategory
    {
        return TaskCategory::create($data);
    }

    /**
     * 更新分类
     *
     * @param int $id 分类ID
     * @param array $data 更新数据
     * @return TaskCategory
     */
    public function updateCategory(int $id, array $data): TaskCategory
    {
        $category = TaskCategory::findOrFail($id);
        $category->update($data);

        return $category->fresh();
    }

    /**
     * 删除分类
     *
     * @param int $id 分类ID
     * @return bool
     */
    public function deleteCategory(int $id): bool
    {
        $category = TaskCategory::findOrFail($id);

        return $category->delete();
    }

    /**
     * 获取任务列表（按家长ID筛选）
     *
     * @param int $parentId 家长ID
     * @param array $filters 筛选条件
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getTasks(int $parentId, array $filters = [])
    {
        $query = Task::with(['category', 'reward', 'rewardLadders'])
            ->where('parent_id', $parentId);

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['cycle_type'])) {
            $query->where('cycle_type', $filters['cycle_type']);
        }

        $perPage = $filters['per_page'] ?? 20;

        return $query->orderByDesc('id')->paginate($perPage);
    }

    /**
     * 获取任务详情（含奖励和阶梯）
     *
     * @param int $id 任务ID
     * @return Task
     */
    public function getTask(int $id): Task
    {
        return Task::with(['category', 'reward', 'rewardLadders', 'assignments.student', 'completions.student'])
            ->findOrFail($id);
    }

    /**
     * 创建任务（含奖励和阶梯）
     *
     * @param array $data 任务数据
     * @return Task
     */
    public function createTask(array $data): Task
    {
        return DB::transaction(function () use ($data) {
            $rewardData = $data['reward'] ?? [];
            $laddersData = $data['ladders'] ?? [];
            unset($data['reward'], $data['ladders']);

            $task = Task::create($data);

            // 创建奖励
            if (!empty($rewardData)) {
                $rewardData['task_id'] = $task->id;
                TaskReward::create($rewardData);
            }

            // 创建奖励阶梯
            if (!empty($laddersData)) {
                foreach ($laddersData as $ladder) {
                    $ladder['task_id'] = $task->id;
                    TaskRewardLadder::create($ladder);
                }
            }

            return $task->load(['reward', 'rewardLadders']);
        });
    }

    /**
     * 更新任务
     *
     * @param int $id 任务ID
     * @param array $data 更新数据
     * @return Task
     */
    public function updateTask(int $id, array $data): Task
    {
        return DB::transaction(function () use ($id, $data) {
            $task = Task::findOrFail($id);

            $rewardData = $data['reward'] ?? null;
            $laddersData = $data['ladders'] ?? null;
            unset($data['reward'], $data['ladders']);

            $task->update($data);

            // 更新奖励
            if ($rewardData !== null) {
                $reward = TaskReward::where('task_id', $task->id)->first();
                if ($reward) {
                    $reward->update($rewardData);
                } else {
                    $rewardData['task_id'] = $task->id;
                    TaskReward::create($rewardData);
                }
            }

            // 更新奖励阶梯（先删后增）
            if ($laddersData !== null) {
                TaskRewardLadder::where('task_id', $task->id)->delete();
                foreach ($laddersData as $ladder) {
                    $ladder['task_id'] = $task->id;
                    TaskRewardLadder::create($ladder);
                }
            }

            return $task->fresh()->load(['reward', 'rewardLadders']);
        });
    }

    /**
     * 删除任务
     *
     * @param int $id 任务ID
     * @return bool
     */
    public function deleteTask(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $task = Task::findOrFail($id);

            // 删除关联数据
            TaskReward::where('task_id', $id)->delete();
            TaskRewardLadder::where('task_id', $id)->delete();
            TaskAssignment::where('task_id', $id)->delete();
            TaskCompletion::where('task_id', $id)->delete();

            return $task->delete();
        });
    }

    /**
     * 分配任务给学生
     *
     * @param int $taskId 任务ID
     * @param array $studentIds 学生ID数组
     * @return array 创建的分配记录
     */
    public function assignTask(int $taskId, array $studentIds): array
    {
        $task = Task::findOrFail($taskId);
        $assignments = [];

        DB::transaction(function () use ($taskId, $studentIds, &$assignments) {
            foreach ($studentIds as $studentId) {
                // 避免重复分配
                $exists = TaskAssignment::where('task_id', $taskId)
                    ->where('student_id', $studentId)
                    ->exists();

                if (!$exists) {
                    $assignments[] = TaskAssignment::create([
                        'task_id' => $taskId,
                        'student_id' => $studentId,
                        'status' => 'assigned',
                    ]);
                }
            }
        });

        return $assignments;
    }

    /**
     * 学生领取任务
     *
     * @param int $taskId 任务ID
     * @param int $studentId 学生ID
     * @return TaskAssignment
     * @throws \Exception
     */
    public function claimTask(int $taskId, int $studentId): TaskAssignment
    {
        $task = Task::findOrFail($taskId);

        if ($task->status != 1) {
            throw new \Exception('任务已停用');
        }

        // 检查学生是否在可见列表中
        if ($task->visible_students && !in_array('all', $task->visible_students) && !in_array($studentId, $task->visible_students)) {
            throw new \Exception('您无权领取该任务');
        }

        // 检查领取次数限制
        if ($task->limit_enabled) {
            $claimCount = TaskAssignment::where('task_id', $taskId)
                ->where('student_id', $studentId)
                ->count();

            if ($claimCount >= $task->max_claim_count) {
                throw new \Exception('已达到最大领取次数');
            }
        }

        // 检查是否已领取且未完成
        $existingAssignment = TaskAssignment::where('task_id', $taskId)
            ->where('student_id', $studentId)
            ->whereNotIn('status', ['completed'])
            ->first();

        if ($existingAssignment) {
            throw new \Exception('您已领取该任务，请先完成');
        }

        return TaskAssignment::create([
            'task_id' => $taskId,
            'student_id' => $studentId,
            'status' => 'assigned',
        ]);
    }

    /**
     * 开始执行任务
     *
     * @param int $assignmentId 分配ID
     * @return TaskAssignment
     */
    public function startTask(int $assignmentId): TaskAssignment
    {
        $assignment = TaskAssignment::findOrFail($assignmentId);

        if ($assignment->status !== 'assigned') {
            throw new \Exception('当前状态不允许开始执行');
        }

        $assignment->update(['status' => 'in_progress']);

        return $assignment->fresh();
    }

    /**
     * 提交完成任务
     *
     * @param int $assignmentId 分配ID
     * @return TaskCompletion
     */
    public function completeTask(int $assignmentId): TaskCompletion
    {
        $assignment = TaskAssignment::findOrFail($assignmentId);

        if ($assignment->status !== 'in_progress') {
            throw new \Exception('当前状态不允许提交完成');
        }

        return DB::transaction(function () use ($assignment) {
            // 更新分配状态为已完成
            $assignment->update(['status' => 'completed']);

            // 创建完成记录
            $completion = TaskCompletion::create([
                'task_id' => $assignment->task_id,
                'student_id' => $assignment->student_id,
                'status' => 'pending',
                'submission_time' => now()->format('Y-m-d H:i:s'),
            ]);

            return $completion;
        });
    }

    /**
     * 审核完成（approved时发放家庭积分+宠物经验）
     *
     * @param int $completionId 完成记录ID
     * @param string $status 审核状态：approved/rejected
     * @param int $reviewerId 审核人ID
     * @return TaskCompletion
     */
    public function reviewCompletion(int $completionId, string $status, int $reviewerId): TaskCompletion
    {
        if (!in_array($status, ['approved', 'rejected'])) {
            throw new \Exception('无效的审核状态');
        }

        return DB::transaction(function () use ($completionId, $status, $reviewerId) {
            $completion = TaskCompletion::findOrFail($completionId);

            if ($completion->status !== 'pending') {
                throw new \Exception('该记录已审核');
            }

            $completion->update([
                'status' => $status,
                'review_time' => now()->format('Y-m-d H:i:s'),
                'reviewer_id' => $reviewerId,
            ]);

            // 审核通过时发放奖励
            if ($status === 'approved') {
                $this->grantTaskReward($completion);
            }

            return $completion->fresh();
        });
    }

    /**
     * 根据奖励阶梯计算积分
     *
     * @param int $taskId 任务ID
     * @param int $completionTimeMinutes 完成用时（分钟）
     * @return int 计算出的积分值
     */
    public function calculateReward(int $taskId, int $completionTimeMinutes): int
    {
        $ladders = TaskRewardLadder::where('task_id', $taskId)
            ->orderBy('min_time')
            ->get();

        if ($ladders->isEmpty()) {
            // 无阶梯时使用基础奖励
            $reward = TaskReward::where('task_id', $taskId)->first();

            return $reward ? $reward->points : 0;
        }

        // 匹配阶梯：完成用时在 min_time 和 max_time 之间
        foreach ($ladders as $ladder) {
            $maxTime = $ladder->max_time ?? PHP_INT_MAX;
            if ($completionTimeMinutes >= $ladder->min_time && $completionTimeMinutes <= $maxTime) {
                return $ladder->points;
            }
        }

        // 未匹配到阶梯时使用基础奖励
        $reward = TaskReward::where('task_id', $taskId)->first();

        return $reward ? $reward->points : 0;
    }

    /**
     * 获取学生任务列表
     *
     * @param int $studentId 学生ID
     * @param string|null $status 状态筛选
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getStudentTasks(int $studentId, ?string $status = null)
    {
        $query = TaskAssignment::with(['task.category', 'task.reward', 'task.rewardLadders'])
            ->where('student_id', $studentId);

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->orderByDesc('id')->paginate(20);
    }

    /**
     * 获取待审核列表
     *
     * @param int $parentId 家长ID
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPendingReviews(int $parentId)
    {
        $taskIds = Task::where('parent_id', $parentId)->pluck('id');

        return TaskCompletion::with(['task', 'student'])
            ->whereIn('task_id', $taskIds)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /**
     * 发放任务奖励（积分+宠物经验/心情）
     *
     * @param TaskCompletion $completion 完成记录
     */
    private function grantTaskReward(TaskCompletion $completion): void
    {
        $task = Task::with(['reward', 'rewardLadders'])->find($completion->task_id);
        if (!$task || !$task->reward) {
            return;
        }

        $reward = $task->reward;

        // 发放家庭积分
        if ($reward->points > 0) {
            $this->pointsService->addPoints(
                $completion->student_id,
                $reward->points,
                "完成任务：{$task->name}",
                $completion->reviewer_id,
                'family'
            );
        }

        // 增加宠物经验和心情
        $petSource = 'student';
        $pets = Pet::where('student_id', $completion->student_id)
            ->where('pet_source', $petSource)
            ->get();

        foreach ($pets as $pet) {
            $oldLevel = $pet->level;

            // 增加经验
            if ($reward->experience > 0) {
                $pet->experience += $reward->experience;
                $newLevel = $this->petStatusService->getLevelByExperience($pet->experience);
                $pet->level = $newLevel;

                $this->petService->addPetRecord($pet->id, 'exp_gain', "完成任务「{$task->name}」，经验+{$reward->experience}");

                if ($newLevel > $oldLevel) {
                    $this->petService->addPetRecord($pet->id, 'level_up', "等级从 {$oldLevel} 提升到 {$newLevel}");
                }
            }

            // 增加心情
            if ($reward->happiness > 0) {
                $pet->happiness = min(100, $pet->happiness + $reward->happiness);
                $this->petService->addPetRecord($pet->id, 'mood_change', "完成任务「{$task->name}」，心情+{$reward->happiness}");
            }

            $pet->save();
        }
    }
}
