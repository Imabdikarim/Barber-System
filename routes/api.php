<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BarberInvitationController;
use App\Http\Controllers\ShopOpeningHoursController;
use App\Http\Controllers\ShopStaffSettingsController;
use App\Http\Controllers\StaffAppointmentController;
use App\Http\Controllers\StaffShopController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::post('/login', [SessionController::class, 'apiStore'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [SessionController::class, 'apiShow']);
    Route::post('/logout', [SessionController::class, 'apiDestroy']);

    Route::patch('/user', [SessionController::class, 'apiUpdate'])
        ->middleware([CheckAbilities::class.':account:write', 'throttle:8,1,staff-profile']);

    Route::post('/shops/{shop}/barber-invitations', [BarberInvitationController::class, 'send'])
        ->middleware([CheckAbilities::class.':team:invite', 'throttle:8,1,barber-invitation-send'])
        ->can('manage-shop', 'shop');
    Route::middleware(CheckAbilities::class.':shops:read')->group(function (): void {
        Route::get('/shops', [StaffShopController::class, 'index']);

        Route::get('/shops/{shop}/team', [StaffShopController::class, 'team'])
            ->can('manage-shop', 'shop');

        Route::get('/shops/{shop}/appointments', [StaffShopController::class, 'appointments'])
            ->can('access-shop', 'shop');

        Route::get('/shops/{shop}/opening-hours', [ShopOpeningHoursController::class, 'show'])
            ->can('manage-shop', 'shop');
    });

    Route::get('/shops/{shop}/settings/{section}', [ShopStaffSettingsController::class, 'show'])
        ->whereIn('section', ['chairs', 'shifts', 'services'])
        ->middleware(CheckAbilities::class.':shops:read')
        ->can('manage-shop', 'shop');

    Route::put('/shops/{shop}/settings/{section}', [ShopStaffSettingsController::class, 'update'])
        ->whereIn('section', ['chairs', 'shifts', 'services'])
        ->middleware(CheckAbilities::class.':shop-settings:write')
        ->can('manage-shop', 'shop');

    Route::put('/shops/{shop}/opening-hours', [ShopOpeningHoursController::class, 'update'])
        ->middleware(CheckAbilities::class.':shop-settings:write')
        ->can('manage-shop', 'shop');

    Route::post('/shops/{shop}/appointments', [StaffAppointmentController::class, 'store'])
        ->middleware(CheckAbilities::class.':appointments:write')
        ->can('manage-shop', 'shop');

    Route::patch('/shops/{shop}/appointments/{appointment}/status', [StaffAppointmentController::class, 'updateStatus'])
        ->whereNumber('appointment')
        ->middleware(CheckAbilities::class.':appointments:write')
        ->can('access-shop', 'shop');
});
