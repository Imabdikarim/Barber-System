<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\StaffAppointmentController;
use App\Http\Controllers\StaffShopController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::post('/login', [SessionController::class, 'apiStore'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [SessionController::class, 'apiShow']);
    Route::post('/logout', [SessionController::class, 'apiDestroy']);

    Route::middleware(CheckAbilities::class.':shops:read')->group(function (): void {
        Route::get('/shops', [StaffShopController::class, 'index']);

        Route::get('/shops/{shop}/team', [StaffShopController::class, 'team'])
            ->can('manage-shop', 'shop');

        Route::get('/shops/{shop}/appointments', [StaffShopController::class, 'appointments'])
            ->can('access-shop', 'shop');
    });

    Route::post('/shops/{shop}/appointments', [StaffAppointmentController::class, 'store'])
        ->middleware(CheckAbilities::class.':appointments:write')
        ->can('manage-shop', 'shop');
});