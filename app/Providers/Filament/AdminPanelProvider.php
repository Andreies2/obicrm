<?php

namespace App\Providers\Filament;

use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\MenuItem;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Core\Filament\Pages\AdministrationPage;
use Modules\Core\Models\SystemSetting;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $hasSettings = Schema::hasTable('system_settings');
        $get = fn (string $k, mixed $d = null) => $hasSettings ? SystemSetting::getValue($k, $d) : $d;

        $brandName = (string) $get('crm_name', env('APP_NAME', 'ObiCRM'));
        $footerText = (string) $get('footer_text', '© ObiCRM — Управление автопарком и бизнесом');
        $logoPath = $get('brand_logo');
        $faviconPath = $get('brand_favicon');
        $logoHeight = (string) $get('brand_logo_height', '2.25rem');
        $loginBg = $get('login_bg_image');
        $themeKey = (string) $get('theme_color', 'amber');
        $sidebarStyle = (string) $get('sidebar_style', 'collapsible');
        $sidebarWidth = (string) $get('sidebar_width', '18rem');
        $customCss = (string) $get('custom_css', '');

        $primaryColor = match ($themeKey) {
            'blue' => Color::Blue,
            'emerald' => Color::Emerald,
            'indigo' => Color::Indigo,
            'rose' => Color::Rose,
            'slate' => Color::Slate,
            default => Color::Amber,
        };

        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName($brandName)
            ->brandLogo($logoPath ? fn () => Storage::disk('public')->url($logoPath) : null)
            ->brandLogoHeight($logoHeight)
            ->favicon($faviconPath ? Storage::disk('public')->url($faviconPath) : null)
            ->sidebarWidth($sidebarWidth)
            ->navigation(fn (NavigationBuilder $builder): NavigationBuilder => \Modules\Core\Services\MenuBuilderService::build($builder))
            ->userMenuItems([
                MenuItem::make()
                    ->label('Администрирование')
                    ->url(fn (): string => AdministrationPage::getUrl())
                    ->icon('heroicon-o-cog-6-tooth')
                    ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? true),
            ])
            ->font('Inter')
            ->colors([
                'primary' => $primaryColor,
            ]);

        if ($sidebarStyle === 'top_navigation') {
            $panel->topNavigation();
        } elseif ($sidebarStyle === 'fully_collapsible') {
            $panel->sidebarFullyCollapsibleOnDesktop();
        } else {
            $panel->sidebarCollapsibleOnDesktop();
        }

        return $panel
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverResources(in: base_path('Modules/Core/app/Filament/Resources'), for: 'Modules\\Core\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/Core/app/Filament/Pages'), for: 'Modules\\Core\\Filament\\Pages')
            ->discoverResources(in: base_path('Modules/Studio/app/Filament/Resources'), for: 'Modules\\Studio\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Counterparties/app/Filament/Resources'), for: 'Modules\\Counterparties\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Fleet/app/Filament/Resources'), for: 'Modules\\Fleet\\Filament\\Resources')
            ->discoverPages(in: base_path('Modules/Fleet/app/Filament/Pages'), for: 'Modules\\Fleet\\Filament\\Pages')
            ->discoverResources(in: base_path('Modules/Warehouse/app/Filament/Resources'), for: 'Modules\\Warehouse\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Orders/app/Filament/Resources'), for: 'Modules\\Orders\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Billing/app/Filament/Resources'), for: 'Modules\\Billing\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Communications/app/Filament/Resources'), for: 'Modules\\Communications\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Telematics/app/Filament/Resources'), for: 'Modules\\Telematics\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/AiAgents/app/Filament/Resources'), for: 'Modules\\AiAgents\\Filament\\Resources')
            ->discoverResources(in: base_path('Modules/Analytics/app/Filament/Resources'), for: 'Modules\\Analytics\\Filament\\Resources')
            ->discoverWidgets(in: base_path('Modules/Analytics/app/Filament/Widgets'), for: 'Modules\\Analytics\\Filament\\Widgets')
            ->pages([
                \App\Filament\Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                function () use ($loginBg, $customCss): string {
                    $styles = $customCss;
                    if ($loginBg) {
                        $bgUrl = Storage::disk('public')->url($loginBg);
                        $styles .= "\n.fi-simple-layout { background-image: url('{$bgUrl}'); background-size: cover; background-position: center; }\n.fi-simple-main { background-color: rgba(255,255,255,0.92); backdrop-filter: blur(8px); }";
                    }
                    return $styles !== '' ? "<style>{$styles}</style>" : '';
                }
            )
            ->renderHook(
                PanelsRenderHook::FOOTER,
                fn (): string => Blade::render('<div class="text-center p-4 text-xs text-gray-500">' . e($footerText) . '</div>@livewire(\'aiagents::ai-assistant-widget\')@include(\'core::components.realtime-listener\')'),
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