<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\EggRecord;
use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\PetEgg;
use App\Apps\CmsproPetgarden\Models\PetLevel;
use App\Apps\CmsproPetgarden\Models\PetType;
use App\Apps\CmsproPetgarden\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 彩蛋服务
 * 封装敲蛋、选择蛋、孵化等业务逻辑
 */
class EggService
{
    /**
     * 基础敲蛋次数
     */
    private const BASE_TAP_COUNT = 3;

    /**
     * 每只满级宠物额外敲蛋次数
     */
    private const MAXED_PET_EXTRA_TAPS = 3;

    /**
     * 获取今日剩余敲蛋次数
     *
     * @param int $studentId 学生ID
     * @return int 剩余次数
     */
    public function getDailyTapCount(int $studentId): int
    {
        $maxAttempts = $this->getMaxTapCount($studentId);
        $usedCount = $this->getTodayTapCount($studentId);

        return max(0, $maxAttempts - $usedCount);
    }

    /**
     * 敲彩蛋（随机获得宠物类型，记录敲蛋）
     *
     * @param int $studentId 学生ID
     * @return EggRecord
     * @throws \Exception
     */
    public function tapEgg(int $studentId): EggRecord
    {
        $remaining = $this->getDailyTapCount($studentId);
        if ($remaining <= 0) {
            throw new \Exception('今日敲蛋次数已用完');
        }

        // 随机选择一个宠物类型
        $petTypes = PetType::where('status', 1)->get();
        if ($petTypes->isEmpty()) {
            throw new \Exception('宠物类型配置错误，请联系管理员');
        }
        $randomPetType = $petTypes->random();

        return DB::transaction(function () use ($studentId, $randomPetType) {
            // 记录敲蛋记录
            $record = EggRecord::create([
                'student_id' => $studentId,
                'pet_type_id' => $randomPetType->id,
                'content' => '获得了一个' . $randomPetType->name . '宠物蛋',
            ]);

            // 创建宠物蛋
            PetEgg::create([
                'student_id' => $studentId,
                'pet_type_id' => $randomPetType->id,
                'status' => 'unhatched',
                'selected' => 0,
            ]);

            return $record;
        });
    }

    /**
     * 选择宠物蛋
     *
     * @param int $eggRecordId 敲蛋记录ID
     * @param int $petTypeId 宠物类型ID
     * @return PetEgg
     * @throws \Exception
     */
    public function selectEgg(int $eggRecordId, int $petTypeId): PetEgg
    {
        $egg = PetEgg::where('student_id', function ($query) use ($eggRecordId) {
            $query->select('student_id')
                ->from('app_cmspro_petgarden_egg_records')
                ->where('id', $eggRecordId)
                ->limit(1);
        })
            ->where('pet_type_id', $petTypeId)
            ->where('status', 'unhatched')
            ->first();

        if (!$egg) {
            throw new \Exception('宠物蛋不存在或已孵化');
        }

        // 取消其他蛋的选中状态
        PetEgg::where('student_id', $egg->student_id)
            ->update(['selected' => 0]);

        // 选中当前蛋
        $egg->update(['selected' => 1]);

        return $egg->fresh();
    }

    /**
     * 孵化宠物蛋（创建宠物pet_source='student'，有未满级宠物时不允许孵化新蛋）
     *
     * @param int $eggId 宠物蛋ID
     * @param string $petName 宠物名称
     * @return Pet
     * @throws \Exception
     */
    public function hatchEgg(int $eggId, string $petName): Pet
    {
        $egg = PetEgg::find($eggId);
        if (!$egg) {
            throw new \Exception('宠物蛋不存在');
        }
        if ($egg->status !== 'unhatched') {
            throw new \Exception('该宠物蛋已经孵化过了');
        }

        // 检查是否有未满级宠物
        $maxLevel = $this->getMaxPetLevel();
        $hasUnmaxedPets = Pet::where('student_id', $egg->student_id)
            ->where('pet_source', 'student')
            ->where('level', '<', $maxLevel)
            ->exists();

        if ($hasUnmaxedPets) {
            throw new \Exception('还有未满级的宠物，暂时不能孵化新蛋');
        }

        $petType = PetType::find($egg->pet_type_id);
        if (!$petType) {
            throw new \Exception('宠物类型信息错误');
        }

        return DB::transaction(function () use ($egg, $petName, $petType) {
            // 创建宠物
            $pet = Pet::create([
                'student_id' => $egg->student_id,
                'name' => $petName,
                'type_id' => $petType->id,
                'image' => $petType->default_image,
                'level' => $petType->default_level,
                'experience' => $petType->default_experience,
                'hunger' => $petType->default_hunger,
                'happiness' => $petType->default_happiness,
                'pet_source' => 'student',
                'status' => 1,
            ]);

            // 更新宠物蛋状态
            $egg->update([
                'status' => 'hatched',
                'hatched_pet_id' => $pet->id,
            ]);

            return $pet;
        });
    }

    /**
     * 获取敲蛋记录（分页）
     *
     * @param int $studentId 学生ID
     * @param int $perPage 每页条数
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public function getEggRecords(int $studentId, int $perPage = 15)
    {
        return EggRecord::with('petType')
            ->where('student_id', $studentId)
            ->orderByDesc('create_time')
            ->paginate($perPage);
    }

    /**
     * 获取未孵化蛋列表
     *
     * @param int $studentId 学生ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUnhatchedEggs(int $studentId)
    {
        return PetEgg::with('petType')
            ->where('student_id', $studentId)
            ->where('status', 'unhatched')
            ->orderByDesc('create_time')
            ->get();
    }

    /**
     * 获取今日最大敲蛋次数（基础3次 + 每只满级宠物额外3次）
     *
     * @param int $studentId 学生ID
     * @return int
     */
    private function getMaxTapCount(int $studentId): int
    {
        $maxLevel = $this->getMaxPetLevel();
        $maxedPetsCount = Pet::where('student_id', $studentId)
            ->where('pet_source', 'student')
            ->where('level', '>=', $maxLevel)
            ->count();

        return self::BASE_TAP_COUNT + ($maxedPetsCount * self::MAXED_PET_EXTRA_TAPS);
    }

    /**
     * 获取今日已敲蛋次数
     *
     * @param int $studentId 学生ID
     * @return int
     */
    private function getTodayTapCount(int $studentId): int
    {
        return EggRecord::where('student_id', $studentId)
            ->whereDate('create_time', Carbon::today())
            ->count();
    }

    /**
     * 获取宠物最大等级
     *
     * @return int
     */
    private function getMaxPetLevel(): int
    {
        $maxLevel = PetLevel::max('level');
        return $maxLevel ?: 10;
    }
}
