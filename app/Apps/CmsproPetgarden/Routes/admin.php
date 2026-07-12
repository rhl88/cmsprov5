<?php

use App\Apps\CmsproPetgarden\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'gradeIndex']);
Route::get('/grades', [ViewController::class, 'gradeIndex']);
Route::get('/classes', [ViewController::class, 'classIndex']);
Route::get('/teachers', [ViewController::class, 'teacherIndex']);
Route::get('/parents', [ViewController::class, 'parentIndex']);
Route::get('/students', [ViewController::class, 'studentIndex']);
Route::get('/pet-types', [ViewController::class, 'petTypeIndex']);
Route::get('/pet-settings', [ViewController::class, 'petSettingIndex']);
Route::get('/pet-levels', [ViewController::class, 'petLevelIndex']);
Route::get('/points-rules', [ViewController::class, 'pointsRuleIndex']);
Route::get('/activation-codes', [ViewController::class, 'activationCodeIndex']);
Route::get('/statistics', [ViewController::class, 'statisticsIndex']);

// 新增后台管理页面路由
Route::get('/pets', [ViewController::class, 'petIndex']);
Route::get('/pet-eggs', [ViewController::class, 'petEggIndex']);
Route::get('/pet-records', [ViewController::class, 'petRecordIndex']);
Route::get('/shop-categories', [ViewController::class, 'shopCategoryIndex']);
Route::get('/shop-items', [ViewController::class, 'shopItemIndex']);
Route::get('/shop-records', [ViewController::class, 'shopRecordIndex']);
Route::get('/points-records', [ViewController::class, 'pointsRecordIndex']);
Route::get('/task-categories', [ViewController::class, 'taskCategoryIndex']);
Route::get('/tasks', [ViewController::class, 'taskIndex']);
Route::get('/task-assignments', [ViewController::class, 'taskAssignmentIndex']);
Route::get('/backpacks', [ViewController::class, 'backpackIndex']);
Route::get('/class-groups', [ViewController::class, 'classGroupIndex']);
Route::get('/egg-records', [ViewController::class, 'eggRecordIndex']);
