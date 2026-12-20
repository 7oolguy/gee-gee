<?php

namespace App\Providers;

use App\Models\Purchase;
use App\Models\Sale;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Stable aliases for stock_movements.source_type, so renaming a model never orphans history.
        Relation::morphMap(['purchase' => Purchase::class, 'sale' => Sale::class]);

        // Shield's setup/generate/super-admin commands can wipe roles and permissions: never in production.
        FilamentShield::prohibitDestructiveCommands($this->app->isProduction());
    }
}
