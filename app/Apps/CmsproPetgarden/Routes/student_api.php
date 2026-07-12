<?php

use App\Apps\CmsproPetgarden\Controllers\Student\EggController;
use App\Apps\CmsproPetgarden\Controllers\Student\PetController;
use App\Apps\CmsproPetgarden\Controllers\Student\PointsController;
use App\Apps\CmsproPetgarden\Controllers\Student\ShopController;
use App\Apps\CmsproPetgarden\Controllers\Student\TaskController;
use Illuminate\Support\Facades\Route;

// 学生端宠物查看API
Route::get('pets', [PetController::class, 'index']);
Route::get('pets/{id}', [PetController::class, 'show']);
Route::get('pets/{id}/records', [PetController::class, 'records']);

// 学生端积分查看API
Route::get('points', [PointsController::class, 'index']);
Route::get('points/school-records', [PointsController::class, 'getSchoolRecords']);
Route::get('points/family-records', [PointsController::class, 'getFamilyRecords']);

// 学生端商店API
Route::get('shop/items', [ShopController::class, 'index']);
Route::get('shop/items/{id}', [ShopController::class, 'show']);
Route::post('shop/purchase', [ShopController::class, 'purchase']);
Route::get('shop/records', [ShopController::class, 'records']);
Route::get('shop/backpack', [ShopController::class, 'backpack']);
Route::post('shop/use-item', [ShopController::class, 'useItem']);
Route::get('shop/categories', [ShopController::class, 'getCategories']);

// 学生端任务API
Route::get('tasks', [TaskController::class, 'index']);
Route::get('tasks/available', [TaskController::class, 'availableTasks']);
Route::post('tasks/claim', [TaskController::class, 'claim']);
Route::post('tasks/start', [TaskController::class, 'start']);
Route::post('tasks/complete', [TaskController::class, 'complete']);
Route::get('tasks/{id}', [TaskController::class, 'show']);

// 学生端彩蛋API
Route::get('eggs', [EggController::class, 'index']);
Route::post('eggs/tap', [EggController::class, 'tap']);
Route::post('eggs/select', [EggController::class, 'select']);
Route::post('eggs/hatch', [EggController::class, 'hatch']);
