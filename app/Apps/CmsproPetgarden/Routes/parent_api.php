<?php

use App\Apps\CmsproPetgarden\Controllers\ParentUser\PetController;
use App\Apps\CmsproPetgarden\Controllers\ParentUser\PointsController;
use App\Apps\CmsproPetgarden\Controllers\ParentUser\ShopController;
use App\Apps\CmsproPetgarden\Controllers\ParentUser\TaskController;
use Illuminate\Support\Facades\Route;

// 家长端宠物管理API
Route::get('pets', [PetController::class, 'index']);
Route::get('pets/{id}', [PetController::class, 'show']);
Route::put('pets/{id}', [PetController::class, 'update']);
Route::post('pets/{id}/play', [PetController::class, 'play']);
Route::put('pets/{id}/level', [PetController::class, 'setLevel']);

// 家长端积分管理API
Route::get('points', [PointsController::class, 'index']);
Route::post('points/grant', [PointsController::class, 'grant']);
Route::get('points/students', [PointsController::class, 'getStudents']);
Route::get('points/rules', [PointsController::class, 'getRules']);
Route::post('points/rules', [PointsController::class, 'storeRule']);
Route::get('points/rules/{id}', [PointsController::class, 'showRule']);
Route::put('points/rules/{id}', [PointsController::class, 'updateRule']);
Route::delete('points/rules/{id}', [PointsController::class, 'destroyRule']);
Route::get('points/students/{studentId}/records', [PointsController::class, 'getRecords']);

// 家长端商店管理API
Route::get('shop/items', [ShopController::class, 'index']);
Route::post('shop/items', [ShopController::class, 'store']);
Route::get('shop/items/{id}', [ShopController::class, 'show']);
Route::put('shop/items/{id}', [ShopController::class, 'update']);
Route::delete('shop/items/{id}', [ShopController::class, 'destroy']);
Route::post('shop/items/{id}/toggle-status', [ShopController::class, 'toggleStatus']);
Route::get('shop/records', [ShopController::class, 'records']);
Route::get('shop/categories', [ShopController::class, 'getCategories']);
Route::post('shop/categories', [ShopController::class, 'storeCategory']);
Route::put('shop/categories/{id}', [ShopController::class, 'updateCategory']);
Route::delete('shop/categories/{id}', [ShopController::class, 'destroyCategory']);
Route::post('shop/grant', [ShopController::class, 'grantItem']);
Route::get('shop/students', [ShopController::class, 'getStudents']);

// 家长端任务管理API
Route::get('tasks', [TaskController::class, 'index']);
Route::post('tasks', [TaskController::class, 'store']);
Route::get('tasks/pending-reviews', [TaskController::class, 'pendingReviews']);
Route::get('tasks/calculate-reward', [TaskController::class, 'calculateReward']);
Route::get('tasks/categories', [TaskController::class, 'getCategories']);
Route::post('tasks/categories', [TaskController::class, 'storeCategory']);
Route::put('tasks/categories/{id}', [TaskController::class, 'updateCategory']);
Route::delete('tasks/categories/{id}', [TaskController::class, 'destroyCategory']);
Route::post('tasks/assign', [TaskController::class, 'assign']);
Route::post('tasks/review', [TaskController::class, 'reviewCompletion']);
Route::get('tasks/{id}', [TaskController::class, 'show']);
Route::put('tasks/{id}', [TaskController::class, 'update']);
Route::delete('tasks/{id}', [TaskController::class, 'destroy']);
