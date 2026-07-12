<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetRecord;
use App\Apps\CmsproPetgarden\Models\Points;
use App\Apps\CmsproPetgarden\Models\PointsRecord;
use App\Apps\CmsproPetgarden\Models\PointsRule;
use Illuminate\Support\Facades\DB;

/**
 * 积分服务
 * 封装积分账户管理、积分发放/扣除、积分规则CRUD、同步宠物经验/心情等业务逻辑
 */
class PointsService
{
    public function __construct(
        private PetStatusService $petStatusService
    ) {}

    /**
     * 获取或创建积分账户
     *
     * @param int $studentId 学生ID
     * @param string $source 来源：school/family
     * @return Points
     */
    public function getOrCreatePointsAccount(int $studentId, string $source): Points
    {
        return Points::firstOrCreate(
            ['student_id' => $studentId, 'source' => $source],
            ['points' => 0]
        );
    }

    /**
     * 增加积分（事务+lockForUpdate+同步宠物经验/心情）
     *
     * @param int $studentId 学生ID
     * @param int $points 增加的积分值（正数）
     * @param string $reason 原因
     * @param int|null $operatorId 操作人ID
     * @param string $source 来源
     * @return Points
     */
    public function addPoints(int $studentId, int $points, string $reason, ?int $operatorId, string $source): Points
    {
        return DB::transaction(function () use ($studentId, $points, $reason, $operatorId, $source) {
            $account = Points::where('student_id', $studentId)
                ->where('source', $source)
                ->lockForUpdate()
                ->first();

            if (!$account) {
                $account = Points::create([
                    'student_id' => $studentId,
                    'points' => 0,
                    'source' => $source,
                ]);
            }

            $account->points += $points;
            $account->save();

            PointsRecord::create([
                'student_id' => $studentId,
                'type' => 'add',
                'points' => $points,
                'reason' => $reason,
                'operator_id' => $operatorId,
                'source' => $source,
            ]);

            return $account;
        });
    }

    /**
     * 扣除积分（余额不足抛异常）
     *
     * @param int $studentId 学生ID
     * @param int $points 扣除的积分值（正数）
     * @param string $reason 原因
     * @param int|null $operatorId 操作人ID
     * @param string $source 来源
     * @return Points
     * @throws \Exception
     */
    public function reducePoints(int $studentId, int $points, string $reason, ?int $operatorId, string $source): Points
    {
        return DB::transaction(function () use ($studentId, $points, $reason, $operatorId, $source) {
            $account = Points::where('student_id', $studentId)
                ->where('source', $source)
                ->lockForUpdate()
                ->first();

            if (!$account || $account->points < $points) {
                throw new \Exception('积分余额不足');
            }

            $account->points -= $points;
            $account->save();

            PointsRecord::create([
                'student_id' => $studentId,
                'type' => 'reduce',
                'points' => $points,
                'reason' => $reason,
                'operator_id' => $operatorId,
                'source' => $source,
            ]);

            return $account;
        });
    }

    /**
     * 获取积分记录（分页）
     *
     * @param int $studentId 学生ID
     * @param string $source 来源
     * @param int $perPage 每页条数
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPointsRecords(int $studentId, string $source, int $perPage = 15)
    {
        return PointsRecord::where('student_id', $studentId)
            ->where('source', $source)
            ->orderByDesc('create_time')
            ->paginate($perPage);
    }

    /**
     * 获取积分规则列表
     *
     * @param string $scope 适用范围
     * @param int|null $creatorId 创建人ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPointsRules(string $scope, ?int $creatorId = null)
    {
        $query = PointsRule::where('scope', $scope)
            ->where('status', 1);

        if ($creatorId !== null) {
            $query->where('creator_id', $creatorId);
        }

        return $query->orderByDesc('id')->get();
    }

    /**
     * 创建积分规则
     *
     * @param array $data 规则数据
     * @return PointsRule
     */
    public function createPointsRule(array $data): PointsRule
    {
        return PointsRule::create($data);
    }

    /**
     * 更新积分规则
     *
     * @param int $id 规则ID
     * @param array $data 更新数据
     * @return PointsRule
     */
    public function updatePointsRule(int $id, array $data): PointsRule
    {
        $rule = PointsRule::findOrFail($id);
        $rule->update($data);

        return $rule->fresh();
    }

    /**
     * 删除积分规则
     *
     * @param int $id 规则ID
     * @return bool
     */
    public function deletePointsRule(int $id): bool
    {
        $rule = PointsRule::findOrFail($id);

        return $rule->delete();
    }

    /**
     * 按规则发放积分
     * 根据规则类型自动判断增加或扣除，同步更新宠物经验/心情/等级
     *
     * @param int $studentId 学生ID
     * @param int $ruleId 规则ID
     * @param int|null $operatorId 操作人ID
     * @param string $source 来源
     * @return Points
     * @throws \Exception
     */
    public function grantPointsByRule(int $studentId, int $ruleId, ?int $operatorId, string $source): Points
    {
        $rule = PointsRule::findOrFail($ruleId);

        if ($rule->status != 1) {
            throw new \Exception('积分规则已禁用');
        }

        return DB::transaction(function () use ($studentId, $rule, $operatorId, $source) {
            // 根据规则类型发放或扣除积分
            if ($rule->type === 'add') {
                $account = $this->addPoints($studentId, $rule->points, $rule->name, $operatorId, $source);
            } else {
                $account = $this->reducePoints($studentId, $rule->points, $rule->name, $operatorId, $source);
            }

            // 同步宠物经验/心情
            $this->syncPetStats($studentId, $rule, $source);

            return $account;
        });
    }

    /**
     * 同步宠物经验和心情
     * 根据积分规则中的 experience/happiness 配置，更新学生宠物的经验和心情值
     *
     * @param int $studentId 学生ID
     * @param PointsRule $rule 积分规则
     * @param string $source 来源
     */
    private function syncPetStats(int $studentId, PointsRule $rule, string $source): void
    {
        if ($rule->experience == 0 && $rule->happiness == 0) {
            return;
        }

        // 根据来源确定宠物来源
        $petSource = $source === 'school' ? 'teacher' : 'student';
        $pets = Pet::where('student_id', $studentId)
            ->where('pet_source', $petSource)
            ->get();

        foreach ($pets as $pet) {
            $oldLevel = $pet->level;

            // 更新经验值
            if ($rule->experience != 0) {
                $pet->experience += $rule->experience;
            }

            // 更新心情值（范围0-100）
            if ($rule->happiness != 0) {
                $pet->happiness = max(0, min(100, $pet->happiness + $rule->happiness));
            }

            // 根据经验重新计算等级
            $newLevel = $this->petStatusService->getLevelByExperience($pet->experience);
            $pet->level = $newLevel;
            $pet->save();

            // 记录经验变化
            if ($rule->experience != 0) {
                PetRecord::create([
                    'pet_id' => $pet->id,
                    'type' => 'exp_gain',
                    'content' => "{$rule->name}，经验" . ($rule->experience > 0 ? '+' : '') . $rule->experience,
                ]);
            }

            // 记录心情变化
            if ($rule->happiness != 0) {
                PetRecord::create([
                    'pet_id' => $pet->id,
                    'type' => 'mood_change',
                    'content' => "{$rule->name}，心情" . ($rule->happiness > 0 ? '+' : '') . $rule->happiness,
                ]);
            }

            // 记录等级变化
            if ($newLevel > $oldLevel) {
                PetRecord::create([
                    'pet_id' => $pet->id,
                    'type' => 'level_up',
                    'content' => "等级从 {$oldLevel} 提升到 {$newLevel}",
                ]);
            } elseif ($newLevel < $oldLevel) {
                PetRecord::create([
                    'pet_id' => $pet->id,
                    'type' => 'level_down',
                    'content' => "等级从 {$oldLevel} 降到 {$newLevel}",
                ]);
            }
        }
    }
}
