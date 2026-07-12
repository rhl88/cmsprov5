<?php

use App\Apps\Versionsvr\Controllers\VersionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [VersionController::class, 'index']);
Route::get('api/versions', [VersionController::class, 'apiList']);
Route::post('api/versions', [VersionController::class, 'store']);
Route::put('api/versions/{id}', [VersionController::class, 'update']);
Route::delete('api/versions/{id}', [VersionController::class, 'destroy']);
Route::post('api/versions/{id}/publish', [VersionController::class, 'publish']);
Route::post('api/versions/{id}/unpublish', [VersionController::class, 'unpublish']);
Route::post('api/packages/upload', [VersionController::class, 'uploadPackage']);
Route::post('api/programs/upload', [VersionController::class, 'uploadProgramPackage']);
