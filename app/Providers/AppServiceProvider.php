<?php

namespace App\Providers;

use App\Models\Restaurant;
use Illuminate\Support\ServiceProvider;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Restaurants are Cashier's customers; our own webhook route is used.
        Cashier::ignoreRoutes();
    }

    public function boot(): void
    {
        Cashier::useCustomerModel(Restaurant::class);
    }
}
