<?php

namespace App\Providers;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\AiAgents\Livewire\AiAssistantWidget;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Models\McpEndpoint;
use Modules\Billing\Models\Invoice;
use Modules\Core\Observers\RealtimeModelObserver;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Models\ProductSerial;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        CreateRecord::disableCreateAnother();

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super_admin') ? true : null;
        });

        Livewire::component('aiagents::ai-assistant-widget', AiAssistantWidget::class);

        $models = [
            Order::class,
            Invoice::class,
            Vehicle::class,
            ProductSerial::class,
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