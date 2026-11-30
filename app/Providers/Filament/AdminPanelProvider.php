<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Webgoeroe\Core\CorePlugin;
use Webgoeroe\Core\Filament\NavigationOrder;
use Webgoeroe\Reviews\ReviewsPlugin;
use Webgoeroe\SeoGrowth\SeoGrowthPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->colors([
                'primary' => Color::hex('#286872'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // Vaste volgorde van de zijbalk-groepen; Instellingen altijd onderaan.
            // Vaste volgorde op elke site: Website, Leads, Vindbaarheid, Reviews, ..., Instellingen.
            ->navigationGroups(NavigationOrder::groups())
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->plugins([
                // Site-basis: pagina's, media, menu's, redirects, header, footer,
                // algemene instellingen, Aanvragen (form_submissions, met de
                // opvolging) en de admin-chrome.
                CorePlugin::make(),
                // Groei-module: Vindbaarheid (Search Console, Analytics, SEO-advies, acties) + Leads → Overzicht.
                SeoGrowthPlugin::make(),
                // Reviews-module: Google-reviews vragen aan contacten (Reviews → Verzoeken + Instellingen).
                ReviewsPlugin::make(),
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
}
