<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\FirstStat;
use App\Filament\Widgets\SecondStat;
use App\Filament\Widgets\ThirdStat;
use App\Filament\Widgets\zProfitChart;
use App\Filament\Widgets\zRegisterChart;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Widgets;
use Filament\Enums\ThemeMode;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Models\Config;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $configs = Config::first();

        FilamentAsset::register([
            Css::make('admin-stylesheet', asset('css/admin.css')),
        ]);

        FilamentView::registerRenderHook(
            PanelsRenderHook::GLOBAL_SEARCH_BEFORE,
            fn (): string => Blade::render(<<<'BLADE'
                <x-filament::button tag="a" :href="$siteUrl" target="_blank" icon="heroicon-o-arrow-up-right" color="gray" class="btn-open-site">
                    Abrir o site
                </x-filament::button>
            BLADE, [
                'siteUrl' => (string) (Config::query()->value('websiteurl') ?: config('app.url')),
            ]),
        );

        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName($configs->website_name . ' Painel')
            ->brandLogo($configs->logomarca)
            ->brandLogoHeight('1.6rem')
            ->favicon($configs->favicon ?? asset('images/favicon.png'))
            ->colors([
                'primary' => $configs->primary_color,
                'Blue' => '#00ACFF',
                'Green' => '#5bdd65',
                'Gold' => '#FFDC19',
                'Orange' => '#FF8026',
                'Red' => '#FF1F25',
                'Purple' => '#A42EFF',
                'Rose' => '#db2777',
            ])
            ->databaseNotifications()
            ->defaultThemeMode(ThemeMode::Dark)
            ->login()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverClusters(in: app_path('Filament/Clusters'), for: 'App\\Filament\\Clusters')
            ->pages([])
            ->widgets([
                FirstStat::class,
                SecondStat::class,
                ThirdStat::class,
                zProfitChart::class,
                zRegisterChart::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->resources([]);
    }
}
