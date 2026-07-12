<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\Pet;
use App\Apps\CmsproPetgarden\Models\Points;
use App\Apps\CmsproPetgarden\Models\Student;
use Illuminate\Support\Facades\DB;

/**
 * 排行榜服务
 * 封装积分、勋章、宠物等级、宠物亲和度排行榜逻辑
 */
class RankingService
{
    /**
     * 积分Top10
     *
     * @param int $classId 班级ID
     * @param int $limit 返回条数
     * @return \Illuminate\Support\Collection
     */
    public function getPointsRanking(int $classId, int $limit = 10)
    {
        return Student::select([
                'app_cmspro_petgarden_students.id',
                'app_cmspro_petgarden_students.name',
                'app_cmspro_petgarden_students.class_id',
            ])
            ->addSelect([
                DB::raw('COALESCE(p.points, 0) as points'),
            ])
            ->leftJoin('app_cmspro_petgarden_points as p', function ($join) {
                $join->on('app_cmspro_petgarden_students.id', '=', 'p.student_id')
                    ->where('p.source', 'school');
            })
            ->where('app_cmspro_petgarden_students.class_id', $classId)
            ->where('app_cmspro_petgarden_students.status', 1)
            ->orderByDesc('points')
            ->orderBy('app_cmspro_petgarden_students.name')
            ->limit($limit)
            ->get();
    }

    /**
     * 勋章Top10
     *
     * @param int $classId 班级ID
     * @param int $limit 返回条数
     * @return \Illuminate\Support\Collection
     */
    public function getMedalsRanking(int $classId, int $limit = 10)
    {
        return Student::select([
                'app_cmspro_petgarden_students.id',
                'app_cmspro_petgarden_students.name',
                'app_cmspro_petgarden_students.medals',
            ])
            ->where('app_cmspro_petgarden_students.class_id', $classId)
            ->where('app_cmspro_petgarden_students.status', 1)
            ->orderByDesc('app_cmspro_petgarden_students.medals')
            ->orderBy('app_cmspro_petgarden_students.name')
            ->limit($limit)
            ->get();
    }

    /**
     * 宠物等级Top10
     *
     * @param int $classId 班级ID
     * @param int $limit 返回条数
     * @return \Illuminate\Support\Collection
     */
    public function getPetLevelRanking(int $classId, int $limit = 10)
    {
        return Pet::select([
                'app_cmspro_petgarden_pets.id as pet_id',
                'app_cmspro_petgarden_pets.name as pet_name',
                'app_cmspro_petgarden_pets.level',
                'app_cmspro_petgarden_pets.experience',
                'app_cmspro_petgarden_students.id as student_id',
                'app_cmspro_petgarden_students.name as student_name',
            ])
            ->join('app_cmspro_petgarden_students', 'app_cmspro_petgarden_pets.student_id', '=', 'app_cmspro_petgarden_students.id')
            ->where('app_cmspro_petgarden_students.class_id', $classId)
            ->where('app_cmspro_petgarden_students.status', 1)
            ->orderByDesc('app_cmspro_petgarden_pets.level')
            ->orderByDesc('app_cmspro_petgarden_pets.experience')
            ->orderBy('app_cmspro_petgarden_students.name')
            ->limit($limit)
            ->get();
    }

    /**
     * 宠物亲和度Top10
     *
     * @param int $classId 班级ID
     * @param int $limit 返回条数
     * @return \Illuminate\Support\Collection
     */
    public function getPetHappinessRanking(int $classId, int $limit = 10)
    {
        return Pet::select([
                'app_cmspro_petgarden_pets.id as pet_id',
                'app_cmspro_petgarden_pets.name as pet_name',
                'app_cmspro_petgarden_pets.level',
                'app_cmspro_petgarden_pets.happiness',
                'app_cmspro_petgarden_students.id as student_id',
                'app_cmspro_petgarden_students.name as student_name',
            ])
            ->join('app_cmspro_petgarden_students', 'app_cmspro_petgarden_pets.student_id', '=', 'app_cmspro_petgarden_students.id')
            ->where('app_cmspro_petgarden_students.class_id', $classId)
            ->where('app_cmspro_petgarden_students.status', 1)
            ->orderByDesc('app_cmspro_petgarden_pets.happiness')
            ->orderBy('app_cmspro_petgarden_students.name')
            ->limit($limit)
            ->get();
    }
}
