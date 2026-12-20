<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PainelPanelProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    PainelPanelProvider::class,
];
