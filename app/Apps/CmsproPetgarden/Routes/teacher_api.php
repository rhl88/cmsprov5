<?php

use App\Apps\CmsproPetgarden\Controllers\Teacher\ClassController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\EggController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\PetController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\PointsController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\RankingController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\ShopController;
use App\Apps\CmsproPetgarden\Controllers\Teacher\StudentController;
use Illuminate\Support\Facades\Route;

// 老师端宠物管理API
Route::get('pets', [PetController::class, 'index']);
Route::post('pets', [PetController::class, 'store']);
Route::post('pets/batch', [PetController::class, 'batchStore']);
Route::get('pets/{id}', [PetController::class, 'show']);
Route::put('pets/{id}', [PetController::class, 'update']);
Route::delete('pets/{id}', [PetController::class, 'destroy']);
Route::post('pets/{id}/play', [PetController::class, 'play']);
Route::put('pets/{id}/level', [PetController::class, 'setLevel']);
Route::post('pets/{id}/use-item', [PetController::class, 'useItem']);
Route::get('pets/{id}/records', [PetController::class, 'records']);

// 老师端积分管理API
Route::get('points', [PointsController::class, 'index']);
Route::post('points/grant', [PointsController::class, 'grant']);
Route::post('points/batch-grant', [PointsController::class, 'batchGrant']);
Route::get('points/students', [PointsController::class, 'getStudents']);
Route::get('points/rules', [PointsController::class, 'getRules']);
Route::post('points/rules', [PointsController::class, 'storeRule']);
Route::get('points/rules/{id}', [PointsController::class, 'showRule']);
Route::put('points/rules/{id}', [PointsController::class, 'updateRule']);
Route::delete('points/rules/{id}', [PointsController::class, 'destroyRule']);
Route::get('points/records', [PointsController::class, 'getRecords']);
Route::get('points/students/{studentId}/records', [PointsController::class, 'getRecords']);

// 老师端商店管理API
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

// 老师端彩蛋管理API
Route::get('eggs', [EggController::class, 'index']);
Route::get('eggs/unhatched', [EggController::class, 'unhatchedEggs']);

// 老师端排行榜API
Route::get('ranking/points', [RankingController::class, 'points']);
Route::get('ranking/medals', [RankingController::class, 'medals']);
Route::get('ranking/pet-level', [RankingController::class, 'petLevel']);
Route::get('ranking/pet-happiness', [RankingController::class, 'petHappiness']);

// 老师端班级管理API
Route::get('classes', [ClassController::class, 'index']);
Route::post('classes', [ClassController::class, 'store']);
Route::get('classes/grades', [ClassController::class, 'grades']);
Route::get('classes/{id}', [ClassController::class, 'show']);
Route::put('classes/{id}', [ClassController::class, 'update']);
Route::delete('classes/{id}', [ClassController::class, 'destroy']);
Route::get('classes/{classId}/groups', [ClassController::class, 'groups']);
Route::post('classes/{classId}/groups', [ClassController::class, 'storeGroup']);
Route::put('classes/{classId}/groups/{groupId}', [ClassController::class, 'updateGroup']);
Route::delete('classes/{classId}/groups/{groupId}', [ClassController::class, 'destroyGroup']);
Route::get('classes/{classId}/parents', [ClassController::class, 'parents']);
Route::post('classes/{classId}/parents/import', [ClassController::class, 'importParents']);

// 老师端学生管理API
Route::get('students', [StudentController::class, 'index']);
Route::post('students', [StudentController::class, 'store']);
Route::get('students/{id}', [StudentController::class, 'show']);
Route::put('students/{id}', [StudentController::class, 'update']);
Route::delete('students/{id}', [StudentController::class, 'destroy']);
Route::get('students/export', [StudentController::class, 'export']);
Route::post('students/import', [StudentController::class, 'import']);
