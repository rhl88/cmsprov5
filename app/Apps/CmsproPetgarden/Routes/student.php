<?php

use App\Apps\CmsproPetgarden\Controllers\Student\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/pets', [ViewController::class, 'petIndex']);
Route::get('/pets/{id}', [ViewController::class, 'petDetail']);
Route::get('/points', [ViewController::class, 'pointsIndex']);
Route::get('/shop', [ViewController::class, 'shopIndex']);
Route::get('/shop/records', [ViewController::class, 'shopRecords']);
Route::get('/tasks', [ViewController::class, 'taskIndex']);
Route::get('/tasks/{id}', [ViewController::class, 'taskDetail']);
Route::get('/eggs', [ViewController::class, 'eggIndex']);
Route::get('/eggs/hatch', [ViewController::class, 'eggHatch']);
