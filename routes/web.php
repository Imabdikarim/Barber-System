<?php

use App\Http\Controllers\AdminOverviewController;
use App\Http\Controllers\AdminShopController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BarberInvitationController;
use App\Http\Controllers\OwnerInvitationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'app');
Route::view('/login', 'app')->name('login');

Route::post('/login', [SessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/owner-invitations/accepted', [OwnerInvitationController::class, 'accepted'])
    ->name('owner-invitations.accepted');

Route::get('/owner-invitations/{token}', [OwnerInvitationController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('owner-invitations.show');

Route::post('/owner-invitations/{token}', [OwnerInvitationController::class, 'accept'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:5,1');

Route::get('/barber-invitations/accepted', [BarberInvitationController::class, 'accepted'])
        ->name('barber-invitations.accepted');

Route::get('/barber-invitations/{token}', [BarberInvitationController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->name('barber-invitations.show');

Route::post('/barber-invitations/{token}', [BarberInvitationController::class, 'accept'])
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:5,1,barber-invitation-accept');
Route::middleware(['auth', 'can:access-admin'])->group(function (): void {
    Route::get('/admin/data/shops', [AdminShopController::class, 'index']);
    Route::post('/admin/data/shops', [AdminShopController::class, 'store']);
    Route::get('/admin/data/overview', AdminOverviewController::class);
    Route::post('/admin/data/shops/{shop}/owner-invitations', [OwnerInvitationController::class, 'send'])
        ->middleware('throttle:10,1');

    Route::get('/admin/data/users', [AdminUserController::class, 'index']);

    Route::view('/admin/{path?}', 'app')->where('path', '.*');
});
