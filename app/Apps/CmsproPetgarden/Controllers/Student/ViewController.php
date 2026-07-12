<?php

namespace App\Apps\CmsproPetgarden\Controllers\Student;

use App\Apps\CmsproPetgarden\Services\RoleService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    /**
     * 学生端首页
     */
    public function index()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.index', [
            'student' => $student,
        ]);
    }

    /**
     * 宠物列表
     */
    public function petIndex()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.pets.index', [
            'student' => $student,
        ]);
    }

    /**
     * 宠物详情
     */
    public function petDetail(int $id)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.pets.detail', [
            'student' => $student,
            'petId' => $id,
        ]);
    }

    /**
     * 积分查看
     */
    public function pointsIndex()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.points.index', [
            'student' => $student,
        ]);
    }

    /**
     * 商店浏览
     */
    public function shopIndex()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.shop.index', [
            'student' => $student,
        ]);
    }

    /**
     * 购买记录
     */
    public function shopRecords()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.shop.records', [
            'student' => $student,
        ]);
    }

    /**
     * 任务列表
     */
    public function taskIndex()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.tasks.index', [
            'student' => $student,
        ]);
    }

    /**
     * 任务详情
     */
    public function taskDetail(int $id)
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.tasks.detail', [
            'student' => $student,
            'taskId' => $id,
        ]);
    }

    /**
     * 彩蛋乐园
     */
    public function eggIndex()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.eggs.index', [
            'student' => $student,
        ]);
    }

    /**
     * 孵化页面
     */
    public function eggHatch()
    {
        $roleService = app(RoleService::class);
        $student = $roleService->getStudentByUserId(Auth::id());

        return view('petgarden::Student.eggs.hatch', [
            'student' => $student,
        ]);
    }
}
