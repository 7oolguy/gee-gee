<?php

namespace App\Providers;

use App\Models\Purchase;
use App\Models\Sells;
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
        Relation::morphMap(['purchase' => Purchase::class, 'sale' => Sells::class]);
    }
}
