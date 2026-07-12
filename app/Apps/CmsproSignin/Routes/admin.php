<?php

use App\Apps\CmsproSignin\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'recordIndex']);
Route::get('/records', [ViewController::class, 'recordIndex']);
Route::get('/rewards', [ViewController::class, 'rewardIndex']);
Route::get('/rewards/form', [ViewController::class, 'rewardForm']);
Route::get('/rewards/form/{id}', [ViewController::class, 'rewardForm']);
Route::get('/extensions', [ViewController::class, 'extensionIndex']);
Route::get('/extensions/detail/{id}', [ViewController::class, 'extensionDetail']);
Route::get('/treasures', [ViewController::class, 'treasureIndex']);
Route::get('/treasures/form', [ViewController::class, 'treasureForm']);
Route::get('/treasures/form/{id}', [ViewController::class, 'treasureForm']);
Route::get('/slots', [ViewController::class, 'slotIndex']);
Route::get('/slots/form', [ViewController::class, 'slotForm']);
Route::get('/slots/form/{id}', [ViewController::class, 'slotForm']);
