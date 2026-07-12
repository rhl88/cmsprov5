<?php

use App\Apps\CmsproAppointment\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'institutionIndex']);
Route::get('/institutions', [ViewController::class, 'institutionIndex']);
Route::get('/institutions/form', [ViewController::class, 'institutionForm']);
Route::get('/departments', [ViewController::class, 'departmentIndex']);
Route::get('/departments/form', [ViewController::class, 'departmentForm']);
Route::get('/doctors', [ViewController::class, 'doctorIndex']);
Route::get('/doctors/form', [ViewController::class, 'doctorForm']);
Route::get('/schedules', [ViewController::class, 'scheduleIndex']);
Route::get('/schedules/form', [ViewController::class, 'scheduleForm']);
Route::get('/schedules/calendar', [ViewController::class, 'scheduleCalendar']);
Route::get('/special-schedules', [ViewController::class, 'specialScheduleIndex']);
Route::get('/special-schedules/form', [ViewController::class, 'specialScheduleForm']);
Route::get('/schedule-templates', [ViewController::class, 'scheduleTemplateIndex']);
Route::get('/schedule-templates/form', [ViewController::class, 'scheduleTemplateForm']);
Route::get('/appointments', [ViewController::class, 'appointmentIndex']);
Route::get('/appointments/detail', [ViewController::class, 'appointmentDetail']);
Route::get('/patients', [ViewController::class, 'patientIndex']);
Route::get('/diseases', [ViewController::class, 'diseaseIndex']);
Route::get('/diseases/form', [ViewController::class, 'diseaseForm']);
Route::get('/statistics', [ViewController::class, 'statisticsIndex']);
Route::get('/settings', [ViewController::class, 'settingsIndex']);
