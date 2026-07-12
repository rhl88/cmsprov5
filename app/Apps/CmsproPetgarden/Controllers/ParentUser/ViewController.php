<?php

namespace App\Apps\CmsproPetgarden\Controllers\ParentUser;

use App\Apps\CmsproPetgarden\Services\RoleService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    /**
     * 家长端首页
     */
    public function index()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.index', [
            'parent' => $parent,
        ]);
    }

    /**
     * 家庭宠物列表
     */
    public function petIndex()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.pets.index', [
            'parent' => $parent,
        ]);
    }

    /**
     * 宠物详情
     */
    public function petDetail(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.pets.detail', [
            'parent' => $parent,
            'petId' => $id,
        ]);
    }

    /**
     * 家庭积分管理
     */
    public function pointsIndex()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.points.index', [
            'parent' => $parent,
        ]);
    }

    /**
     * 家庭商店
     */
    public function shopIndex()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.shop.index', [
            'parent' => $parent,
        ]);
    }

    /**
     * 家庭任务管理
     */
    public function taskIndex()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.tasks.index', [
            'parent' => $parent,
        ]);
    }

    /**
     * 创建任务页面
     */
    public function taskCreate()
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.tasks.create', [
            'parent' => $parent,
        ]);
    }

    /**
     * 任务详情页面
     */
    public function taskDetail(int $id)
    {
        $roleService = app(RoleService::class);
        $parent = $roleService->getParentByUserId(Auth::id());

        return view('petgarden::ParentUser.tasks.detail', [
            'parent' => $parent,
            'taskId' => $id,
        ]);
    }
}
