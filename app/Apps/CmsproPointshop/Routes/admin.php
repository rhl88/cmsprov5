<?php

use App\Apps\CmsproPointshop\Controllers\Admin\ViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ViewController::class, 'goodsIndex']);
Route::get('/categories', [ViewController::class, 'categoryIndex']);
Route::get('/categories/form', [ViewController::class, 'categoryForm']);
Route::get('/goods', [ViewController::class, 'goodsIndex']);
Route::get('/goods/form', [ViewController::class, 'goodsForm']);
Route::get('/virtual-items', [ViewController::class, 'virtualItemIndex']);
Route::get('/virtual-items/form', [ViewController::class, 'virtualItemForm']);
Route::get('/virtual-items/import', [ViewController::class, 'virtualItemImport']);
Route::get('/orders', [ViewController::class, 'orderIndex']);
Route::get('/orders/detail', [ViewController::class, 'orderDetail']);
