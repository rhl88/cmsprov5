<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetRecord;
use App\Apps\CmsproPetgarden\Models\PetType;
use Illuminate\Support\Facades\DB;

/**
 * 宠物服务
 * 封装宠物 CRUD、玩耍、经验、成长记录等业务逻辑
 */
class PetService
{
    public function __construct(
        private PetStatusService $petStatusService
    ) {}

    /**
     * 获取学生宠物列表
     *
     * @param int $studentId 学生ID
     * @param string|null $petSource 宠物来源筛选
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getPetsByStudent(int $studentId, ?string $petSource = null)
    {
        $query = Pet::where('student_id', $studentId);

        if ($petSource !== null) {
            $query->where('pet_source', $petSource);
        }

        return $query->get();
    }

    /**
     * 获取宠物详情（含状态计算）
     *
     * @param int $petId 宠物ID
     * @return Pet|null
     */
    public function getPetDetail(int $petId): ?Pet
    {
        $pet = Pet::with(['student', 'petType'])->find($petId);

        if (!$pet) {
            return null;
        }

        // 更新宠物状态（消耗计算）
        $pet = $this->petStatusService->updatePetStatus($pet);

        return $pet;
    }

    /**
     * 创建宠物
     *
     * @param array $data 宠物数据
     * @return Pet
     */
    public function createPet(array $data): Pet
    {
        // 如果未指定等级/经验/饥饿/心情，从宠物类型获取默认值
        if (isset($data['type_id']) && !isset($data['level'])) {
            $petType = PetType::find($data['type_id']);
            if ($petType) {
                $data['level'] = $data['level'] ?? $petType->default_level;
                $data['experience'] = $data['experience'] ?? $petType->default_experience;
                $data['hunger'] = $data['hunger'] ?? $petType->default_hunger;
                $data['happiness'] = $data['happiness'] ?? $petType->default_happiness;
                $data['image'] = $data['image'] ?? $petType->default_image;
            }
        }

        return Pet::create($data);
    }

    /**
     * 批量创建宠物
     *
     * @param array $studentIds 学生ID数组
     * @param array $data 宠物公共数据
     * @return array 创建的宠物集合
     */
    public function batchCreatePets(array $studentIds, array $data): array
    {
        $pets = [];
        DB::transaction(function () use ($studentIds, $data, &$pets) {
            foreach ($studentIds as $studentId) {
                $petData = array_merge($data, ['student_id' => $studentId]);
                $pets[] = $this->createPet($petData);
            }
        });

        return $pets;
    }

    /**
     * 更新宠物信息
     *
     * @param int $petId 宠物ID
     * @param array $data 更新数据
     * @return Pet
     */
    public function updatePet(int $petId, array $data): Pet
    {
        $pet = Pet::findOrFail($petId);
        $pet->update($data);

        return $pet->fresh();
    }

    /**
     * 删除宠物
     *
     * @param int $petId 宠物ID
     * @return bool
     */
    public function deletePet(int $petId): bool
    {
        $pet = Pet::findOrFail($petId);

        return $pet->delete();
    }

    /**
     * 玩耍
     *
     * @param int $petId 宠物ID
     * @return Pet
     */
    public function playWithPet(int $petId): Pet
    {
        $pet = Pet::findOrFail($petId);

        return $this->petStatusService->processPlayAction($pet);
    }

    /**
     * 增加经验（含等级升级检测+成长记录）
     *
     * @param int $petId 宠物ID
     * @param int $exp 增加的经验值
     * @return Pet
     */
    public function addExperience(int $petId, int $exp): Pet
    {
        $pet = Pet::findOrFail($petId);
        $oldLevel = $pet->level;

        $pet->experience += $exp;

        // 检测等级变化
        $newLevel = $this->petStatusService->getLevelByExperience($pet->experience);
        $pet->level = $newLevel;
        $pet->save();

        // 记录获得经验
        $this->addPetRecord($pet->id, 'exp_gain', "获得了 {$exp} 点经验");

        // 等级升级时记录
        if ($newLevel > $oldLevel) {
            $this->addPetRecord($pet->id, 'level_up', "等级从 {$oldLevel} 提升到 {$newLevel}");
        }

        return $pet->fresh();
    }

    /**
     * 添加成长记录
     *
     * @param int $petId 宠物ID
     * @param string $type 记录类型
     * @param string $content 记录内容
     * @return PetRecord
     */
    public function addPetRecord(int $petId, string $type, string $content): PetRecord
    {
        return PetRecord::create([
            'pet_id' => $petId,
            'type' => $type,
            'content' => $content,
        ]);
    }

    /**
     * 获取成长记录（分页）
     *
     * @param int $petId 宠物ID
     * @param int $perPage 每页条数
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getPetRecords(int $petId, int $perPage = 15)
    {
        return PetRecord::where('pet_id', $petId)
            ->orderByDesc('create_time')
            ->paginate($perPage);
    }
}
