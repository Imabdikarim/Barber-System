<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BarberInvitationController;
use App\Http\Controllers\BookingAvailabilityController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\CustomerSessionController;
use App\Http\Controllers\ShopBookingSettingsController;
use App\Http\Controllers\ShopOpeningHoursController;
use App\Http\Controllers\ShopStaffSettingsController;
use App\Http\Controllers\StaffAppointmentController;
use App\Http\Controllers\StaffShopController;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::prefix('booking/shops/{shop:slug}')->middleware('throttle:60,1,booking-availability')->group(function (): void {
    Route::get('/', [BookingAvailabilityController::class, 'catalog']);
    Route::get('/availability', [BookingAvailabilityController::class, 'slots']);
});

Route::get('/booking/shops', [ShopBookingSettingsController::class, 'directory'])
    ->middleware('throttle:60,1,booking-directory');

Route::prefix('customer')->group(function (): void {
    Route::post('/register', [CustomerSessionController::class, 'register'])->middleware('throttle:5,1,customer-register');
    Route::post('/login', [CustomerSessionController::class, 'login'])->middleware('throttle:8,1,customer-login');

    Route::middleware(['auth:sanctum', CheckAbilities::class.':customer:book'])->group(function (): void {
        Route::get('/user', [CustomerSessionController::class, 'show']);
        Route::post('/logout', [CustomerSessionController::class, 'logout']);
        Route::get('/appointments', [CustomerBookingController::class, 'index']);
        Route::post('/shops/{shop:slug}/appointments', [CustomerBookingController::class, 'store'])
            ->middleware('throttle:8,1,customer-create-booking');
        Route::post('/appointments/{appointment}/proof', [CustomerBookingController::class, 'proof'])
            ->whereNumber('appointment')->middleware('throttle:8,1,customer-receipt');
        Route::post('/appointments/{appointment}/cancel', [CustomerBookingController::class, 'cancel'])
            ->whereNumber('appointment');
        Route::post('/appointments/{appointment}/reschedule', [CustomerBookingController::class, 'reschedule'])
            ->whereNumber('appointment')->middleware('throttle:8,1,customer-reschedule');
    });
});

Route::post('/login', [SessionController::class, 'apiStore'])
    ->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [SessionController::class, 'apiShow']);
    Route::patch('/user', [SessionController::class, 'apiUpdate'])
        ->middleware([CheckAbilities::class.':account:write', 'throttle:8,1,staff-profile']);
    Route::post('/logout', [SessionController::class, 'apiDestroy']);

    Route::middleware(CheckAbilities::class.':shops:read')->group(function (): void {
        Route::get('/shops', [StaffShopController::class, 'index']);
        Route::get('/shops/{shop}/team', [StaffShopController::class, 'team'])
            ->can('manage-shop', 'shop');
        Route::get('/shops/{shop}/appointments', [StaffShopController::class, 'appointments'])
            ->can('access-shop', 'shop');
        Route::get('/shops/{shop}/opening-hours', [ShopOpeningHoursController::class, 'show'])
            ->can('manage-shop', 'shop');
    });

    Route::prefix('shops/{shop}')->middleware('can:manage-shop,shop')->group(function (): void {
        Route::get('/booking-settings', [ShopBookingSettingsController::class, 'show'])
            ->middleware(CheckAbilities::class.':shops:read');
        Route::put('/booking-settings', [ShopBookingSettingsController::class, 'update'])
            ->middleware(CheckAbilities::class.':shop-settings:write');
        Route::post('/customer-invitations', [ShopBookingSettingsController::class, 'invite'])
            ->middleware([CheckAbilities::class.':team:invite', 'throttle:5,1,customer-invitation']);

        Route::get('/booking-reviews', [CustomerBookingController::class, 'reviewList'])
            ->middleware(CheckAbilities::class.':shop-settings:write');
        Route::get('/booking-reviews/{appointment}/receipt', [CustomerBookingController::class, 'receipt'])
            ->whereNumber('appointment')->middleware(CheckAbilities::class.':shop-settings:write');
        Route::patch('/booking-reviews/{appointment}', [CustomerBookingController::class, 'review'])
            ->whereNumber('appointment')->middleware(CheckAbilities::class.':shop-settings:write');
    });

    Route::post('/shops/{shop}/barber-invitations', [BarberInvitationController::class, 'send'])
        ->middleware([CheckAbilities::class.':team:invite', 'throttle:8,1,barber-invitation-send'])
        ->can('manage-shop', 'shop');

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
