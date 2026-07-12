<?php

namespace App\Apps\CmsproPetgarden\Controllers\Admin;

use Illuminate\Routing\Controller;

class ViewController extends Controller
{
    public function gradeIndex()
    {
        return view('petgarden::Admin.grades.index');
    }

    public function classIndex()
    {
        return view('petgarden::Admin.classes.index');
    }

    public function teacherIndex()
    {
        return view('petgarden::Admin.teachers.index');
    }

    public function parentIndex()
    {
        return view('petgarden::Admin.parents.index');
    }

    public function studentIndex()
    {
        return view('petgarden::Admin.students.index');
    }

    public function petTypeIndex()
    {
        return view('petgarden::Admin.pet_types.index');
    }

    public function petSettingIndex()
    {
        return view('petgarden::Admin.pet_settings.index');
    }

    public function petLevelIndex()
    {
        return view('petgarden::Admin.pet_levels.index');
    }

    public function pointsRuleIndex()
    {
        return view('petgarden::Admin.points_rules.index');
    }

    public function activationCodeIndex()
    {
        return view('petgarden::Admin.activation_codes.index');
    }

    public function statisticsIndex()
    {
        return view('petgarden::Admin.statistics.index');
    }

    // 新增后台管理页面入口
    public function petIndex()
    {
        return view('petgarden::Admin.pets.index');
    }

    public function petEggIndex()
    {
        return view('petgarden::Admin.pet_eggs.index');
    }

    public function petRecordIndex()
    {
        return view('petgarden::Admin.pet_records.index');
    }

    public function shopCategoryIndex()
    {
        return view('petgarden::Admin.shop_categories.index');
    }

    public function shopItemIndex()
    {
        return view('petgarden::Admin.shop_items.index');
    }

    public function shopRecordIndex()
    {
        return view('petgarden::Admin.shop_records.index');
    }

    public function pointsRecordIndex()
    {
        return view('petgarden::Admin.points_records.index');
    }

    public function taskCategoryIndex()
    {
        return view('petgarden::Admin.task_categories.index');
    }

    public function taskIndex()
    {
        return view('petgarden::Admin.tasks.index');
    }

    public function taskAssignmentIndex()
    {
        return view('petgarden::Admin.task_assignments.index');
    }

    public function backpackIndex()
    {
        return view('petgarden::Admin.backpacks.index');
    }

    public function classGroupIndex()
    {
        return view('petgarden::Admin.class_groups.index');
    }

    public function eggRecordIndex()
    {
        return view('petgarden::Admin.egg_records.index');
    }
}
