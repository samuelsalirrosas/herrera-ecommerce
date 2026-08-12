<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('/admin')
            //->domain('admin.localhost')
            ->login()
            ->authGuard('admin')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->brandName('Herrera.')
            ->brandLogo(new HtmlString(<<<'HTML'
                <div class="flex flex-col items-center justify-center leading-tight">
                    <span class="text-xl font-bold tracking-tight text-gray-950 dark:text-white">
                        Herrera<span class="opacity-40">.</span>
                    </span>
                </div>
                HTML))
            ->brandLogoHeight('auto')
            // Orden explícito del sidebar -- sin esto, Filament ordena los grupos
            // por el orden en que va descubriendo los Resources (no garantizado),
            // no por el orden en que queremos mostrarlos.
            ->navigationGroups([
                NavigationGroup::make('Gestión'),
                NavigationGroup::make('Ventas'),
                NavigationGroup::make('Logística'),
                NavigationGroup::make('Contenido'),
            ])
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
            // Estilo global para las manijas de arrastre (Repeater, Builder, KeyValue y
            // reorder de tablas): icono de 8 puntos en vez de las flechas por defecto,
            // cursor de "agarrar" y fila con borde punteado en el lugar de destino al
            // arrastrar. Se inyecta como CSS puro (sin build/tema propio) porque el
            // panel no tiene un theme Vite personalizado todavía.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => <<<'HTML'
                    <style>
                        [x-sortable-handle] {
                            cursor: grab !important;
                        }

                        [x-sortable-handle]:active {
                            cursor: grabbing !important;
                        }

                        [x-sortable-handle] .fi-icon-btn-icon {
                            display: none;
                        }

                        [x-sortable-handle] .fi-icon-btn::before {
                            content: '';
                            display: block;
                            width: 12px;
                            height: 20px;
                            background-image: radial-gradient(circle, currentColor 1.3px, transparent 1.4px);
                            background-size: 6px 5px;
                            background-repeat: round;
                        }

                        /* Fila/placeholder punteado en el punto donde se soltará el elemento arrastrado. */
                        .fi-sortable-ghost {
                            opacity: 0.4;
                            outline: 1px dashed currentColor;
                            outline-offset: -1px;
                            background-color: transparent !important;
                        }

                        .fi-sortable-ghost td {
                            background-color: transparent !important;
                        }
                    </style>
                    HTML,
            )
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
            ]);
    }
}
