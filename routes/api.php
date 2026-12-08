<?php

use App\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [SessionController::class, 'apiStore'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [SessionController::class, 'apiShow']);
    Route::post('/logout', [SessionController::class, 'apiDestroy']);
});