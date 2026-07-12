<?php

use App\Apps\CmsproAppointment\Controllers\Home\AppointmentController;
use App\Apps\CmsproAppointment\Controllers\Home\DoctorController;
use App\Apps\CmsproAppointment\Controllers\Home\InstitutionController;
use App\Apps\CmsproAppointment\Controllers\Home\IndexController;
use App\Apps\CmsproAppointment\Controllers\Home\SearchController;
use Illuminate\Support\Facades\Route;

// 首页
Route::get('/', [IndexController::class, 'index']);

// 机构
Route::get('/institutions', [InstitutionController::class, 'index']);
Route::get('/institutions/{id}', [InstitutionController::class, 'show']);

// 医生
Route::get('/doctors', [DoctorController::class, 'index']);
Route::get('/doctors/{id}', [DoctorController::class, 'show']);
Route::get('/doctors/{id}/calendar', [DoctorController::class, 'calendar']);

// 预约
Route::get('/appointments/create', [AppointmentController::class, 'create']);
Route::get('/appointments/result', [AppointmentController::class, 'result']);

// 搜索
Route::get('/search', [SearchController::class, 'index']);
