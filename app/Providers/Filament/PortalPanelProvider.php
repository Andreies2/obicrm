<?php

namespace App\Providers\Filament;

use App\Http\Middleware\SwitchTenantDatabase;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->profile()
            ->path('portal')
            ->brandName('ObiCRM Портал')
            ->login()
            ->profile()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->sidebarCollapsibleOnDesktop()
            ->font('Inter')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\\Filament\\Portal\\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\\Filament\\Portal\\Pages')
            ->discoverWidgets(in: app_path('Filament/Portal/Widgets'), for: 'App\\Filament\\Portal\\Widgets')
            ->tap(function (Panel $panel): void {
                $modulesPath = base_path('Modules');
                if (! is_dir($modulesPath)) {
                    return;
                }

                foreach (scandir($modulesPath) as $module) {
                    if ($module === '.' || $module === '..') {
                        continue;
                    }

                    if (is_dir($resources = "{$modulesPath}/{$module}/app/Filament/Portal/Resources")) {
                        $panel->discoverResources(in: $resources, for: "Modules\\{$module}\\Filament\\Portal\\Resources");
                    }
                    if (is_dir($pages = "{$modulesPath}/{$module}/app/Filament/Portal/Pages")) {
                        $panel->discoverPages(in: $pages, for: "Modules\\{$module}\\Filament\\Portal\\Pages");
                    }
                    if (is_dir($widgets = "{$modulesPath}/{$module}/app/Filament/Portal/Widgets")) {
                        $panel->discoverWidgets(in: $widgets, for: "Modules\\{$module}\\Filament\\Portal\\Widgets");
                    }
                }
            })
            ->pages([
                Pages\Dashboard::class,
            ])
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->renderHook(
                'panels::body.end',
                function (): string {
                    $version = file_exists(base_path('version.txt')) ? trim(file_get_contents(base_path('version.txt'))) : 'N/A';
                    $year = now()->year;
                    $footerText = "Разработано: Балтаг Андрей Васильевич, {$year}. Версия: {$version}";
                    return Blade::render('<div class="text-center p-4 text-xs text-gray-500">'.e($footerText).'</div>');
                }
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
            ->renderHook(\Filament\View\PanelsRenderHook::FOOTER, fn (): string => \Illuminate\Support\Facades\Blade::render('@include(\'core::components.realtime-listener\')'))
            ->authMiddleware([
                Authenticate::class,
                SwitchTenantDatabase::class,
            ]);
    }
}
