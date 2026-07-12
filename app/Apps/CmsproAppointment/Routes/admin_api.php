<?php

use App\Apps\CmsproAppointment\Controllers\Admin\AppointmentController;
use App\Apps\CmsproAppointment\Controllers\Admin\DepartmentController;
use App\Apps\CmsproAppointment\Controllers\Admin\DiseaseController;
use App\Apps\CmsproAppointment\Controllers\Admin\DoctorController;
use App\Apps\CmsproAppointment\Controllers\Admin\InstitutionController;
use App\Apps\CmsproAppointment\Controllers\Admin\PatientController;
use App\Apps\CmsproAppointment\Controllers\Admin\ScheduleController;
use App\Apps\CmsproAppointment\Controllers\Admin\ScheduleTemplateController;
use App\Apps\CmsproAppointment\Controllers\Admin\SettingController;
use App\Apps\CmsproAppointment\Controllers\Admin\StatisticsController;
use App\Apps\CmsproAppointment\Controllers\Admin\VisitController;
use Illuminate\Support\Facades\Route;

Route::prefix('api')->group(function () {
    Route::prefix('institutions')->controller(InstitutionController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('departments')->controller(DepartmentController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('tree', 'tree');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('doctors')->controller(DoctorController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
        Route::put('{id}/departments', 'syncDepartments');
        Route::get('{id}/consultation-settings', 'consultationSettings');
        Route::put('{id}/consultation-settings', 'updateConsultationSettings');
    });

    Route::prefix('schedules')->controller(ScheduleController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('calendar', 'calendar');
        Route::post('batch', 'batchStore');
        Route::post('batch-work', 'batchWork');
        Route::post('batch-rest', 'batchRest');
        Route::post('reverse', 'reverseStore');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('special-schedules')->controller(SpecialScheduleController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('schedule-templates')->controller(ScheduleTemplateController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
        Route::post('{id}/apply', 'apply');
    });

    Route::prefix('appointments')->controller(AppointmentController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{id}', 'show');
        Route::put('{id}/confirm', 'confirm');
        Route::put('{id}/cancel', 'cancel');
        Route::put('{id}/arrive', 'arrive');
        Route::put('{id}/refund', 'refund');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('patients')->controller(PatientController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('{id}', 'show');
    });

    Route::prefix('diseases')->controller(DiseaseController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('all', 'all');
        Route::get('{id}', 'show');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
        Route::put('{id}/status', 'updateStatus');
    });

    Route::prefix('statistics')->controller(StatisticsController::class)->group(function () {
        Route::get('overview', 'overview');
        Route::get('appointment', 'appointment');
        Route::get('institution', 'institution');
        Route::get('doctor', 'doctor');
        Route::get('channel', 'channel');
        Route::get('revenue', 'revenue');
    });

    Route::prefix('import')->controller(StatisticsController::class)->group(function () {
        Route::post('institutions', 'importInstitutions');
        Route::post('doctors', 'importDoctors');
        Route::post('departments', 'importDepartments');
        Route::get('institution-template', 'downloadInstitutionTemplate');
        Route::get('doctor-template', 'downloadDoctorTemplate');
    });

    Route::prefix('settings')->controller(SettingController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('/', 'update');
    });

    Route::prefix('visits')->controller(VisitController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
    });
});
