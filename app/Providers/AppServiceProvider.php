<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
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
        Gate::policy(Order::class, OrderPolicy::class);

        Gate::define('orders.view', function (User $user, ?Order $order = null): bool {
            if (! ($user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir', 'operator']))) {
                return false;
            }

            return $order ? app(OrderPolicy::class)->view($user, $order) : true;
        });

        Gate::define('orders.create', fn (User $user): bool => $user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir']));

        Gate::define('orders.cancel', function (User $user, ?Order $order = null): bool {
            if (! ($user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir']))) {
                return false;
            }

            return $order ? app(OrderPolicy::class)->cancel($user, $order) : true;
        });

        Gate::define('payments.create', function (User $user, ?Order $order = null): bool {
            if (! ($user->is_active && $user->hasRole(['owner', 'admin_cabang', 'kasir']))) {
                return false;
            }

            return $order ? app(OrderPolicy::class)->recordPayment($user, $order) : true;
        });

        Gate::define('reports.export', fn (User $user): bool => $user->is_active && $user->hasRole(['owner', 'admin_cabang']));

        Gate::define('users.manage', fn (User $user): bool => $user->is_active && $user->hasRole(['owner', 'admin_cabang']));
    }
}
