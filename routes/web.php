<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\ShopWorkspaceController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');
Route::view('/login', 'app')->name('login');

Route::post('/login', [SessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/workspace', ShopWorkspaceController::class)
    ->middleware('auth')
    ->name('shop.workspace');

Route::view('/admin/{path?}', 'app')
    ->where('path', '.*')
    ->middleware(['auth', 'can:access-admin']);