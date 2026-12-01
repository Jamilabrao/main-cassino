<?php

namespace App\Providers\Filament;

use App\Models\Config;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentAsset;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Http\Middleware\CheckAffiliation;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
use Illuminate\Contracts\View\View;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $configs = Config::first();

        FilamentAsset::register([
            Css::make('admin-stylesheet', asset('css/admin.css')),
        ]);

        FilamentView::registerRenderHook(
            PanelsRenderHook::SIDEBAR_NAV_START,
            fn (): View => view('userCard'),
        );
        FilamentView::registerRenderHook(
            PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
            fn (): string => Blade::render("
                <p style='opacity:0.8;font-size:0.8rem;text-align:center; margin-top: -0.6rem'>
                    Você pode usar o mesmo email e senha do site principal.
                </p>
                <script>
                    const partners = document.createElement('div')
                    partners.className = ''
                    partners.textContent = 'Afiliados'
                    document.querySelector('.fi-logo').after(partners)
                </script>

                @include('partials.styles')

                <style>
                    .fi-simple-main{
                                        
                        border-bottom-width: 0.2rem;
                        border-color: var(--primary-color);;
                    }
                </style>

            "),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_START,
            fn (): string => Blade::render("

                <style>
                    
                    .fi-simple-layout{                    
                        border-top-width: 0.3rem;
                        border-color: var(--primary-color);;
                    }
                </style>

            "),
        );            

        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->brandName($configs->website_name . ' Afiliados')
            ->defaultThemeMode(ThemeMode::Dark)
            ->login()
            ->font('MontSerrat')
            ->darkMode(true)
            ->colors([
                'primary' => $configs->primary_color,
            ])
            ->brandLogo($configs->logomarca)
            ->favicon($configs->favicon)
            ->viteTheme('resources/css/filament/app/theme.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([

            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([ ])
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
                CheckAffiliation::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
