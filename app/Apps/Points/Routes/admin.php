<?php

use App\Apps\Points\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'typeIndex']);
Route::get('/types', [ViewController::class, 'typeIndex']);
Route::get('/type/form', [ViewController::class, 'typeForm']);
Route::get('/rules', [ViewController::class, 'ruleIndex']);
Route::get('/rules/form', [ViewController::class, 'ruleForm']);
Route::get('/source-channels', [ViewController::class, 'sourceChannelIndex']);
Route::get('/accounts', [ViewController::class, 'accountIndex']);
Route::get('/accounts/adjust', [ViewController::class, 'accountAdjust']);
Route::get('/transactions', [ViewController::class, 'transactionIndex']);
