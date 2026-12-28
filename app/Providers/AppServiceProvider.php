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
        CreateRecord::disableCreateAnother();

        \Filament\Tables\Table::configureUsing(function (\Filament\Tables\Table $table): void {
            $table
                ->searchDebounce('350ms')
                ->searchPlaceholder('Живой поиск по всем полям...')
                ->filtersLayout(\Filament\Tables\Enums\FiltersLayout::AboveContentCollapsible)
                ->persistFiltersInSession()
                ->persistSearchInSession();
        });

        TextInput::configureUsing(fn (TextInput $c) => $c->extraInputAttributes(['spellcheck' => 'true', 'lang' => 'ru']));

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

        $models = [
            Order::class,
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