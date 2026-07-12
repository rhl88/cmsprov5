<?php

namespace App\Apps\CmsproPetgarden\Services;

use App\Apps\CmsproPetgarden\Models\ParentModel;
use App\Apps\CmsproPetgarden\Models\Student;
use App\Apps\CmsproPetgarden\Models\Teacher;

class RoleService
{
    /**
     * 获取用户当前角色
     */
    public function getCurrentRole(int $userId): ?string
    {
        if ($this->getTeacherByUserId($userId)) {
            return 'teacher';
        }
        if ($this->getParentByUserId($userId)) {
            return 'parent';
        }
        if ($this->getStudentByUserId($userId)) {
            return 'student';
        }
        return null;
    }

    /**
     * 根据用户ID获取老师记录
     */
    public function getTeacherByUserId(int $userId): ?Teacher
    {
        return Teacher::where('user_id', $userId)->first();
    }

    /**
     * 根据用户ID获取家长记录
     */
    public function getParentByUserId(int $userId): ?ParentModel
    {
        return ParentModel::where('user_id', $userId)->first();
    }

    /**
     * 根据用户ID获取学生记录
     */
    public function getStudentByUserId(int $userId): ?Student
    {
        return Student::where('user_id', $userId)->first();
    }

    /**
     * 根据角色获取首页路径
     */
    public function getHomePath(string $role): string
    {
        return match ($role) {
            'teacher' => '/pet/teacher',
            'parent'  => '/pet/parent',
            'student' => '/pet/student',
            default   => '/pet',
        };
    }
}
