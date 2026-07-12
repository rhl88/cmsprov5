<?php

use App\Apps\CmsproPetgarden\Controllers\Teacher\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'index']);
Route::get('/pets', [ViewController::class, 'petIndex']);
Route::get('/pets/{id}', [ViewController::class, 'petDetail']);
Route::get('/points', [ViewController::class, 'pointsIndex']);
Route::get('/shop', [ViewController::class, 'shopIndex']);
Route::get('/eggs', [ViewController::class, 'eggIndex']);
Route::get('/ranking', [ViewController::class, 'rankingIndex']);
Route::get('/classes', [ViewController::class, 'classIndex']);
Route::get('/students', [ViewController::class, 'studentIndex']);
