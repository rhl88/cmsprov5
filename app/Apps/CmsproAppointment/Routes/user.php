<?php

use App\Apps\CmsproAppointment\Controllers\User\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/institutions', [ViewController::class, 'institutions']);
Route::get('/doctors', [ViewController::class, 'doctors']);
Route::get('/appointments', [ViewController::class, 'appointments']);
Route::get('/appointments/{id}', [ViewController::class, 'appointmentDetail']);
Route::get('/patients', [ViewController::class, 'patients']);
