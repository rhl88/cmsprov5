<?php

use App\Apps\CmsproPetgarden\Controllers\ParentUser\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/pets', [ViewController::class, 'petIndex']);
Route::get('/pets/{id}', [ViewController::class, 'petDetail']);
Route::get('/points', [ViewController::class, 'pointsIndex']);
Route::get('/shop', [ViewController::class, 'shopIndex']);
Route::get('/tasks', [ViewController::class, 'taskIndex']);
Route::get('/tasks/create', [ViewController::class, 'taskCreate']);
Route::get('/tasks/{id}', [ViewController::class, 'taskDetail']);
