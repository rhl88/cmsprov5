<?php

namespace App\Apps\CmsproPetgarden\Controllers\Teacher;

use App\Apps\CmsproPetgarden\Services\RoleService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    /**
     * 老师端首页
     */
    public function index()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 班级宠物列表
     */
    public function petIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.pets.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 宠物详情
     */
    public function petDetail(int $id)
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.pets.detail', [
            'teacher' => $teacher,
            'petId' => $id,
        ]);
    }

    /**
     * 积分管理
     */
    public function pointsIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.points.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 商店管理
     */
    public function shopIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.shop.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 彩蛋管理
     */
    public function eggIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.eggs.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 排行榜
     */
    public function rankingIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.ranking.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 班级管理
     */
    public function classIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.classes.index', [
            'teacher' => $teacher,
        ]);
    }

    /**
     * 学生管理
     */
    public function studentIndex()
    {
        $roleService = app(RoleService::class);
        $teacher = $roleService->getTeacherByUserId(Auth::id());

        return view('petgarden::Teacher.students.index', [
            'teacher' => $teacher,
        ]);
    }
}
