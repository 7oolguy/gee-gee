<?php

namespace App\Providers\Filament;

use App\Filament\Painel\Pages\Dashboard;
use App\Filament\Painel\Pages\NewSale;
use App\Filament\Painel\Pages\Reports;
use App\Filament\Resources\Items\ItemResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Filament\Resources\Sales\SaleResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Item;
use BackedEnum;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\View\View;

use function Filament\Support\original_request;

/**
 * Day-to-day management area ("Gestão" on the design canvas) at /painel. It reuses the /admin
 * resources and Shield permissions, but has its own look (brown sidebar, Fraunces headings),
 * its own dashboard and a navigation with the canvas wording. /admin stays as it is.
 */
class PainelPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('painel')
            ->path('painel')
            ->brandName(config('app.name'))
            ->font('DM Sans', provider: LocalFontProvider::class)
            ->serifFont('Fraunces', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): HtmlString => Vite::fonts())
            // The light logo shows on cream (login); the theme swaps in the dark-mode logo on the brown sidebar.
            ->brandLogo(fn (): string => asset('logo-light.svg'))
            ->darkModeBrandLogo(fn (): string => asset('logo-dark.svg'))
            ->brandLogoHeight('3rem')
            ->favicon(fn (): string => asset('favicon-light.svg'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('favicons'))
            // The canvas only has a light version; the sidebar is brown in any case.
            ->darkMode(false)
            // Canvas layout: the brown sidebar runs full height with the logo in it, so no topbar.
            // Filament then moves global search into the sidebar and shows a menu button on mobile.
            ->topbar(false)
            // Our own card (initial, name, role, logout) replaces the user menu at the sidebar's foot.
            ->userMenu(false)
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): View => view('filament.painel.sidebar-user-card'))
            ->login()
            ->databaseTransactions()
            ->colors(AdminPanelProvider::colors())
            ->viteTheme('resources/css/filament/painel/theme.css')
            ->plugins([FilamentShieldPlugin::make()])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverWidgets(in: app_path('Filament/Painel/Widgets'), for: 'App\Filament\Painel\Widgets')
            ->pages([Dashboard::class, NewSale::class, Reports::class])
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => $builder
                ->items([
                    ...Dashboard::getNavigationItems(),
                    self::resourceItem(ItemResource::class, 'Estoque', Heroicon::OutlinedCube)
                        ->badge(fn (): ?string => self::lowStockBadge(), 'warning'),
                    self::resourceItem(PurchaseResource::class, 'Compras', Heroicon::OutlinedShoppingCart),
                    // As on the canvas, "Vendas" opens the point of sale (history below it); roles that
                    // can only view sales land on the plain history list.
                    self::resourceItem(SaleResource::class, 'Vendas', Heroicon::OutlinedArrowTrendingUp)
                        ->url(fn (): string => NewSale::canAccess() ? NewSale::getUrl(panel: 'painel') : SaleResource::getUrl(panel: 'painel'))
                        ->isActiveWhen(fn (): bool => original_request()->routeIs(
                            NewSale::getRouteName(Filament::getPanel('painel')),
                            SaleResource::getRouteBaseName(Filament::getPanel('painel')).'.*',
                        )),
                    self::resourceItem(ProductResource::class, 'Anúncios e preços', Heroicon::OutlinedTag),
                    Reports::getNavigationItems()[0]->visible(fn (): bool => Reports::canAccess()),
                ])
                ->groups([
                    NavigationGroup::make('Equipe')->items([
                        self::resourceItem(UserResource::class, 'Pessoas', Heroicon::OutlinedUsers),
                        self::resourceItem(RoleResource::class, 'Papéis e permissões', Heroicon::OutlinedShieldCheck),
                    ]),
                ]))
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
     * A resource's own navigation item with this panel's label and icon. A custom navigation skips
     * Filament's per-resource registration, so visibility is checked here: a role only sees what its
     * permissions open (the pages themselves are still guarded by the policies).
     *
     * @param  class-string<\Filament\Resources\Resource>  $resource
     */
    private static function resourceItem(string $resource, string $label, BackedEnum $icon): NavigationItem
    {
        return $resource::getNavigationItems()[0]
            ->label($label)
            ->icon($icon)
            // The resource's own icon would come back as the active one (e.g. a bag for Vendas).
            ->activeIcon($icon)
            ->group(null)
            ->visible(fn (): bool => $resource::canAccess());
    }

    /** "3 baixos" next to Estoque, as on the canvas; nothing when no item is running low. */
    private static function lowStockBadge(): ?string
    {
        $count = Item::query()->lowStock()->count();

        return $count > 0 ? "{$count} ".($count === 1 ? 'baixo' : 'baixos') : null;
    }
}
