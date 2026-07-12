<?php

use App\Apps\CmsproForum\Controllers\Home\AuthController;
use App\Apps\CmsproForum\Controllers\Home\CategoryController;
use App\Apps\CmsproForum\Controllers\Home\ForumController;
use App\Apps\CmsproForum\Controllers\Home\SearchController;
use App\Apps\CmsproForum\Controllers\Home\TopicController;
use App\Apps\CmsproForum\Controllers\Home\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ForumController::class, 'index'])->name('forum.index');
Route::get('/c/{slug}', [CategoryController::class, 'show'])->name('forum.category.show');
Route::get('/t/{id}', [TopicController::class, 'show'])->name('forum.topic.show');
Route::get('/create', [TopicController::class, 'create'])->name('forum.topic.create');
Route::post('/create', [TopicController::class, 'store']);
Route::get('/t/{id}/edit', [TopicController::class, 'edit'])->name('forum.topic.edit');
Route::put('/t/{id}', [TopicController::class, 'update']);
Route::get('/u/{id}', [UserController::class, 'show'])->name('forum.user.show');
Route::get('/search', [SearchController::class, 'search'])->name('forum.search');
Route::get('/login', [AuthController::class, 'loginForm'])->name('forum.login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::get('/register', [AuthController::class, 'registerForm'])->name('forum.register');
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('forum.logout');
