<?php

namespace App\Providers;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', function (User $user): bool {
            return (bool) $user->is_admin;
        });
        Gate::define('access-shop', fn (User $user, Shop $shop): bool => $user->activeShops()->whereKey($shop->getKey())->exists()
        );

        Gate::define('manage-shop', fn (User $user, Shop $shop): bool => $user->activeShops()
            ->whereKey($shop->getKey())
            ->wherePivot('role', 'owner')
            ->exists()
        );
    }
}
