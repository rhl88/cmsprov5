<?php

use App\Apps\CmsproAppointment\Controllers\Api\AppointmentApiController;
use App\Apps\CmsproAppointment\Controllers\Api\CalendarApiController;
use App\Apps\CmsproAppointment\Controllers\Api\PaymentApiController;
use App\Apps\CmsproAppointment\Controllers\Api\PublicApiController;
use Illuminate\Support\Facades\Route;

// 公开接口（无需登录）
Route::get('/institutions', [PublicApiController::class, 'institutionList']);
Route::get('/institutions/{id}', [PublicApiController::class, 'institutionShow']);
Route::get('/doctors', [PublicApiController::class, 'doctorList']);
Route::get('/doctors/{id}', [PublicApiController::class, 'doctorShow']);
Route::get('/departments', [PublicApiController::class, 'departmentList']);
Route::get('/search', [PublicApiController::class, 'search']);
Route::get('/calendar', [CalendarApiController::class, 'getCalendar']);

// 需要登录的接口
Route::middleware(['auth:web'])->group(function () {
    // 号源预占
    Route::post('/hold', [AppointmentApiController::class, 'holdSlot']);

    // 预约
    Route::post('/appointments', [AppointmentApiController::class, 'createAppointment']);
    Route::post('/appointments/{id}/cancel', [AppointmentApiController::class, 'cancelAppointment']);

    // 就诊人
    Route::get('/patients', [AppointmentApiController::class, 'getPatients']);
    Route::post('/patients', [AppointmentApiController::class, 'storePatient']);
});

// 支付回调（系统内部调用）
Route::post('/payment/callback', [PaymentApiController::class, 'paymentCallback']);
Route::post('/payment/refund', [PaymentApiController::class, 'refundCallback']);
