<?php

use App\Apps\CmsproAppointment\Controllers\User\AppointmentController;
use App\Apps\CmsproAppointment\Controllers\User\DoctorController;
use App\Apps\CmsproAppointment\Controllers\User\InstitutionController;
use App\Apps\CmsproAppointment\Controllers\User\PatientController;
use Illuminate\Support\Facades\Route;

// 机构
Route::get('/institutions', [InstitutionController::class, 'index']);
Route::get('/institutions/{id}', [InstitutionController::class, 'show']);

// 医生
Route::get('/doctors', [DoctorController::class, 'index']);
Route::get('/doctors/{id}', [DoctorController::class, 'show']);
Route::get('/doctors/{id}/calendar', [DoctorController::class, 'calendar']);

// 预约
Route::post('/appointments', [AppointmentController::class, 'store']);
Route::get('/appointments', [AppointmentController::class, 'index']);
Route::get('/appointments/{id}', [AppointmentController::class, 'show']);
Route::post('/appointments/{id}/cancel', [AppointmentController::class, 'cancel']);

// 就诊人
Route::get('/patients', [PatientController::class, 'index']);
Route::get('/patients/{id}', [PatientController::class, 'show']);
Route::post('/patients', [PatientController::class, 'store']);
Route::put('/patients/{id}', [PatientController::class, 'update']);
Route::delete('/patients/{id}', [PatientController::class, 'destroy']);
Route::post('/patients/{id}/default', [PatientController::class, 'setDefault']);
