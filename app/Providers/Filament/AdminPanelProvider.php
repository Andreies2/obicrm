<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureStaffPanelAccess;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Core\Models\SystemSetting;
use Modules\Core\Services\MenuBuilderService;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel = $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(\App\Filament\Pages\Auth\EditProfilePage::class)
            ->userMenuItems(array(
                \Filament\Navigation\MenuItem::make()
                    ->label('Администрирование')
                    ->url(fn (): string => \Modules\Core\Filament\Pages\AdministrationPage::getUrl())
                    ->icon('heroicon-o-cog-6-tooth')
                    ->visible(fn (): bool => auth()->user()?->hasRole('super_admin') ?? false),
            ))
            ->font('Inter')
            ->brandName(fn () => SystemSetting::getValue('crm_name', 'ObiCRM'))
            ->brandLogo(function () {
                $logo = SystemSetting::getValue('brand_logo');
                return $logo ? Storage::url($logo) : null;
            })
            ->brandLogoHeight(fn () => SystemSetting::getValue('brand_logo_height', '2.25rem'))
            ->favicon(function () {
                $fav = SystemSetting::getValue('brand_favicon');
                return $fav ? Storage::url($fav) : null;
            })
            ->colors(array(
                'primary' => SystemSetting::getThemeColor(),
                'gray' => Color::Slate,
            ))
            ->topNavigation(SystemSetting::getValue('sidebar_style', 'left') === 'top')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth((string) SystemSetting::getValue('sidebar_width', '16rem'))
            ->renderHook(PanelsRenderHook::HEAD_END, function () {
                $bg = SystemSetting::getValue('login_bg_image');
                $css = (string) SystemSetting::getValue('custom_css', '');
                $bgCss = $bg ? ".fi-simple-layout { background-image: url('" . Storage::url($bg) . "') !important; background-size: cover !important; background-position: center !important; }" : '';
                return new HtmlString("<style>{$bgCss}\n{$css}</style>");
            })
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => Blade::render("<style>
            .fi-header-heading { font-size: 1.35rem !important; line-height: 1.75rem !important; white-space: nowrap; }
            .fi-header { flex-wrap: wrap !important; gap: 0.75rem !important; } .fi-header-actions { flex-wrap: wrap !important; gap: 0.5rem !important; }
        </style>
        @include('partials.back-bar')
        @livewire('global-alert-notifier')
        @livewire('warehouse::topbar-barcode-scanner') @livewire('communications::topbar-notifications-bell')"))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => Blade::render("@livewire('aiagents::ai-assistant-widget')"))
            ->navigation(fn (NavigationBuilder $builder) => MenuBuilderService::build($builder))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets');

        foreach (glob(base_path('Modules/*'), GLOB_ONLYDIR) ?: array() as $moduleDir) {
            $modName = basename($moduleDir);
            if (is_dir("{$moduleDir}/app/Filament/Resources")) {
                $panel->discoverResources(in: "{$moduleDir}/app/Filament/Resources", for: "Modules\\{$modName}\\Filament\\Resources");
            }
            if (is_dir("{$moduleDir}/app/Filament/Pages")) {
                $panel->discoverPages(in: "{$moduleDir}/app/Filament/Pages", for: "Modules\\{$modName}\\Filament\\Pages");
            }
            if (is_dir("{$moduleDir}/app/Filament/Widgets")) {
                $panel->discoverWidgets(in: "{$moduleDir}/app/Filament/Widgets", for: "Modules\\{$modName}\\Filament\\Widgets");
            }
        }

        return $panel
            ->pages(array(
                \App\Filament\Pages\Dashboard::class,
            ))
            ->plugins(array(
                FilamentShieldPlugin::make(),
            ))
            ->middleware(array(
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ))
            ->authMiddleware(array(
                Authenticate::class,
                EnsureStaffPanelAccess::class,
                \App\Http\Middleware\TrackUserPresence::class,
            ));
    }
}