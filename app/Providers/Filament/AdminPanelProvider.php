<?php

namespace App\Providers\Filament;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\View\View;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->brandName(config('app.name'))
            ->font('DM Sans', provider: LocalFontProvider::class)
            ->serifFont('Lora', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): HtmlString => Vite::fonts())
            ->brandLogo(fn (): string => asset('logo-light.svg'))
            ->darkModeBrandLogo(fn (): string => asset('logo-dark.svg'))
            ->brandLogoHeight('3.5rem')
            ->favicon(fn (): string => asset('favicon-light.svg'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('favicons'))
            ->path('admin')
            ->plugins([FilamentShieldPlugin::make()->navigationGroup('Acesso')->navigationSort(2)])
            ->login()
            ->databaseTransactions()
            ->colors(self::colors())
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * Brand palette shared by every panel (/admin and /painel), so both stay on the same rosé and brown.
     *
     * @return array<string, array<int, string>|string>
     */
    public static function colors(): array
    {
        return [
            'primary' => [
                50 => '#FFF9F5',
                100 => '#F9EEE9',
                200 => '#E7D8D0',
                300 => '#E8BCB5',
                400 => '#DFA19B',
                500 => '#C77D78',
                600 => '#593727',
                700 => '#482C20',
                800 => '#3B261D',
                900 => '#30211C',
                950 => '#211B1B',
            ],
            'accent' => Color::hex('#C77D78'),
            'danger' => Color::hex('#BF4F54'),
            'warning' => Color::hex('#A66A24'),
            'success' => Color::hex('#278064'),
            'info' => Color::hex('#416FB0'),
            'gray' => [
                50 => '#FFF9F5',
                100 => '#F9EEE9',
                200 => '#E7D8D0',
                300 => '#D8C7BF',
                400 => '#CAB6AF',
                500 => '#967F75',
                600 => '#775E53',
                700 => '#514342',
                800 => '#403434',
                900 => '#322828',
                950 => '#211B1B',
            ],
        ];
    }
}
