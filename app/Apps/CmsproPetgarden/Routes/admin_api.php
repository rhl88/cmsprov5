<?php

use App\Apps\CmsproPetgarden\Controllers\Admin\ActivationCodeController;
use App\Apps\CmsproPetgarden\Controllers\Admin\BackpackController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ClassController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ClassGroupController;
use App\Apps\CmsproPetgarden\Controllers\Admin\EggRecordController;
use App\Apps\CmsproPetgarden\Controllers\Admin\GradeController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ParentController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetEggController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetLevelController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetRecordController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetSettingController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PetTypeController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PointsRecordController;
use App\Apps\CmsproPetgarden\Controllers\Admin\PointsRuleController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ShopCategoryController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ShopItemController;
use App\Apps\CmsproPetgarden\Controllers\Admin\ShopRecordController;
use App\Apps\CmsproPetgarden\Controllers\Admin\StatisticsController;
use App\Apps\CmsproPetgarden\Controllers\Admin\StudentController;
use App\Apps\CmsproPetgarden\Controllers\Admin\TaskAssignmentController;
use App\Apps\CmsproPetgarden\Controllers\Admin\TaskCategoryController;
use App\Apps\CmsproPetgarden\Controllers\Admin\TaskController;
use App\Apps\CmsproPetgarden\Controllers\Admin\TeacherController;
use Illuminate\Support\Facades\Route;

// 年级
Route::apiResource('grades', GradeController::class)->except(['create', 'edit']);
Route::put('grades/{id}/status', [GradeController::class, 'updateStatus']);

// 班级
Route::apiResource('classes', ClassController::class)->except(['create', 'edit']);
Route::put('classes/{id}/status', [ClassController::class, 'updateStatus']);

// 老师
Route::apiResource('teachers', TeacherController::class)->except(['create', 'edit']);
Route::put('teachers/{id}/status', [TeacherController::class, 'updateStatus']);

// 家长
Route::apiResource('parents', ParentController::class)->except(['create', 'edit']);
Route::put('parents/{id}/status', [ParentController::class, 'updateStatus']);

// 学生
Route::apiResource('students', StudentController::class)->except(['create', 'edit']);
Route::put('students/{id}/status', [StudentController::class, 'updateStatus']);

// 宠物类型
Route::apiResource('pet-types', PetTypeController::class)->except(['create', 'edit']);
Route::put('pet-types/{id}/status', [PetTypeController::class, 'updateStatus']);

// 宠物等级
Route::apiResource('pet-levels', PetLevelController::class)->except(['create', 'edit']);

// 宠物设置
Route::get('pet-settings', [PetSettingController::class, 'index']);
Route::get('pet-settings/{type}', [PetSettingController::class, 'show']);
Route::put('pet-settings/{type}', [PetSettingController::class, 'update']);

// 积分规则
Route::apiResource('points-rules', PointsRuleController::class)->except(['create', 'edit']);
Route::put('points-rules/{id}/status', [PointsRuleController::class, 'updateStatus']);

// 激活码
Route::apiResource('activation-codes', ActivationCodeController::class)->except(['create', 'edit', 'update']);
Route::post('activation-codes/batch-destroy', [ActivationCodeController::class, 'batchDestroy']);

// 宠物管理
Route::apiResource('pets', PetController::class)->except(['create', 'edit']);
Route::put('pets/{id}/status', [PetController::class, 'updateStatus']);

// 宠物蛋管理
Route::apiResource('pet-eggs', PetEggController::class)->except(['create', 'edit', 'update']);

// 宠物成长记录
Route::apiResource('pet-records', PetRecordController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);

// 商品分类
Route::apiResource('shop-categories', ShopCategoryController::class)->except(['create', 'edit']);

// 商品管理
Route::apiResource('shop-items', ShopItemController::class)->except(['create', 'edit']);
Route::put('shop-items/{id}/status', [ShopItemController::class, 'updateStatus']);

// 购买记录
Route::apiResource('shop-records', ShopRecordController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);

// 积分记录
Route::apiResource('points-records', PointsRecordController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);
Route::post('points-records/adjust', [PointsRecordController::class, 'adjust']);

// 任务分类
Route::apiResource('task-categories', TaskCategoryController::class)->except(['create', 'edit']);

// 家庭任务
Route::apiResource('tasks', TaskController::class)->except(['create', 'edit']);
Route::put('tasks/{id}/status', [TaskController::class, 'updateStatus']);

// 任务分配/完成/审核
Route::apiResource('task-assignments', TaskAssignmentController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);
Route::get('task-completions', [TaskAssignmentController::class, 'completions']);
Route::put('task-completions/{id}/review', [TaskAssignmentController::class, 'reviewCompletion']);

// 背包管理
Route::apiResource('backpacks', BackpackController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);

// 班级分组
Route::apiResource('class-groups', ClassGroupController::class)->except(['create', 'edit']);

// 敲蛋记录
Route::apiResource('egg-records', EggRecordController::class)->except(['create', 'edit', 'store', 'update', 'destroy']);

// 数据统计
Route::get('statistics/overview', [StatisticsController::class, 'overview']);
Route::get('statistics/pet', [StatisticsController::class, 'petStatistics']);
Route::get('statistics/points-trend', [StatisticsController::class, 'pointsTrend']);
Route::get('statistics/shop', [StatisticsController::class, 'shopStatistics']);
Route::get('statistics/task', [StatisticsController::class, 'taskStatistics']);
