<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Billing\Models\GlonasssoftSubscription;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Studio\Models\CustomEntity;

class WarmObicrmCache extends Command
{
    protected $signature = 'obicrm:warm-cache';
    protected $description = 'Прогревает кэш конфигураций, маршрутов, представлений, иконок Filament и справочников ObiCRM';

    public function handle(): int
    {
        $this->info('1/4 Сборка кэша маршрутов, представлений и иконок Filament...');
        Artisan::call('view:cache');
        Artisan::call('icons:cache');
        Artisan::call('filament:cache-components');

        $this->info('2/4 Прогрев кэша системного меню и пользовательских сущностей...');
        if (Schema::hasTable('custom_entities')) {
            Cache::remember('obicrm_custom_entities_menu', 3600, fn () => CustomEntity::where('is_system', false)->where('show_in_menu', true)->get());
        }

        $this->info('3/4 Прогрев кэша сводных показателей (Контрагенты, ТС, Абонплата ГЛОНАССSoft)...');
        Cache::remember('obicrm_stats_summary', 300, function () {
            return array(
                'companies' => Schema::hasTable('companies') ? Company::count() : 0,
                'vehicles' => Schema::hasTable('vehicles') ? Vehicle::count() : 0,
                'users' => Schema::hasTable('users') ? User::count() : 0,
                'monthly_billing' => Schema::hasTable('glonasssoft_subscriptions')
                    ? (float) GlonasssoftSubscription::where('is_active', true)->sum('monthly_total')
                    : 0.0,
            );
        });

        $this->info('4/4 Готово! Кэш ObiCRM полностью прогрет.');
        return self::SUCCESS;
    }
}