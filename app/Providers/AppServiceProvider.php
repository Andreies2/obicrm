<?php

namespace App\Providers;

use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\AiAgents\Livewire\AiAssistantWidget;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Models\McpEndpoint;
use Modules\Billing\Models\Invoice;
use Modules\Core\Observers\RealtimeModelObserver;
use Modules\Core\Services\SpellcheckService;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Models\Product;
use Modules\Warehouse\Models\ProductSerial;
use Modules\Warehouse\Models\ProductType;
use Modules\Warehouse\Models\StockDocument;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlite') {
                $pdo = \Illuminate\Support\Facades\DB::connection()->getPdo();
                $pdo->sqliteCreateFunction('LIKE', function ($pattern, $value) {
                    if ($value === null || $pattern === null) {
                        return false;
                    }
                    $regex = '/^' . str_replace(array('%', '_'), array('.*', '.'), preg_quote((string) $pattern, '/')) . '$/iu';
                    return preg_match($regex, (string) $value) === 1;
                }, 2);
            }
        } catch (\Throwable) {
        }
        CreateRecord::disableCreateAnother();

        \Filament\Tables\Table::configureUsing(function (\Filament\Tables\Table $table): void {
            $table
                ->searchDebounce('350ms')
                ->searchPlaceholder('Живой поиск по всем полям...')
                ->filtersLayout(\Filament\Tables\Enums\FiltersLayout::AboveContentCollapsible)
                ->persistFiltersInSession()
                ->persistSearchInSession();
        });

        \Modules\Core\Models\SystemSetting::saved(function ($setting): void {
            \Illuminate\Support\Facades\Cache::forget('obicrm_menu_builder_cfg');
            \Illuminate\Support\Facades\Cache::forget("sys_setting_{$setting->key}");
        });

        \Modules\Studio\Models\CustomEntity::saved(function (): void {
            \Illuminate\Support\Facades\Cache::forget('obicrm_custom_entities_menu');
        });

        \Modules\Communications\Models\StaffChatMessage::created(function ($msg): void {
            if ($msg->recipient_id) {
                \Illuminate\Support\Facades\Cache::forget("obicrm_unread_total_{$msg->recipient_id}");
            }
        });

        \Modules\Counterparties\Models\Company::saved(fn () => \Illuminate\Support\Facades\Cache::forget('obicrm_stats_summary'));
        \Modules\Fleet\Models\Vehicle::saved(fn () => \Illuminate\Support\Facades\Cache::forget('obicrm_stats_summary'));
        \Modules\Billing\Models\GlonasssoftSubscription::saved(fn () => \Illuminate\Support\Facades\Cache::forget('obicrm_stats_summary'));

        \Modules\Billing\Models\Invoice::saved(function ($invoice): void {
            if ($invoice->company) {
                \Modules\Billing\Services\GlonasssoftBillingService::syncCompanyLockByInvoices($invoice->company);
            }
        });

        TextInput::configureUsing(function (TextInput $c): void {
            $c->extraInputAttributes(['spellcheck' => 'true', 'lang' => 'ru'])
                ->suffixAction(
                    Action::make('proofread_input')
                        ->label('Проверить орфографию')
                        ->icon('heroicon-o-check-badge')
                        ->visible(fn () => ! $c->isDisabled() && ! $c->isPassword() && ! $c->isNumeric())
                        ->action(function (Set $set, $state) use ($c): void {
                            $res = SpellcheckService::proofread((string) $state);
                            if ($res['ok']) {
                                $set($c->getName(), $res['corrected']);
                                Notification::make()
                                    ->title('Орфография проверена')
                                    ->body($res['notes'])
                                    ->success()
                                    ->send();
                            }
                        })
                );
        });

        Textarea::configureUsing(function (Textarea $c): void {
            $c->extraInputAttributes(['spellcheck' => 'true', 'lang' => 'ru'])
                ->hintAction(
                    Action::make('proofread_text')
                        ->label('Корректура')
                        ->icon('heroicon-o-check-badge')
                        ->color('primary')
                        ->action(function (Set $set, $state) use ($c): void {
                            $res = SpellcheckService::proofread((string) $state);
                            if ($res['ok']) {
                                $set($c->getName(), $res['corrected']);
                                Notification::make()
                                    ->title('Орфография и стиль проверены')
                                    ->body($res['notes'])
                                    ->success()
                                    ->send();
                            }
                        })
                );
        });

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        Livewire::component('aiagents::ai-assistant-widget', AiAssistantWidget::class);
        Livewire::component('warehouse::topbar-barcode-scanner', \Modules\Warehouse\Livewire\TopbarBarcodeScanner::class);
        Livewire::component('studio::visual-layout-manager', \Modules\Studio\Livewire\VisualLayoutManager::class);
        Livewire::component('communications::topbar-notifications-bell', \Modules\Communications\Livewire\TopbarNotificationsBell::class);

        $models = [
            Order::class,
            \Modules\Communications\Models\InternalMessage::class,
            Invoice::class,
            Vehicle::class,
            Product::class,
            ProductType::class,
            ProductSerial::class,
            StockDocument::class,
            Company::class,
            AiAgent::class,
            McpEndpoint::class,
        ];

        foreach ($models as $modelClass) {
            if (class_exists($modelClass)) {
                $modelClass::observe(RealtimeModelObserver::class);
            }
        }
    }
}