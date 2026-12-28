<?php

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Models\DashboardWidget;
use Modules\Billing\Models\Invoice;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Models\ProductSerial;

class SummaryKpiWidget extends BaseWidget
{
    protected static ?int $sort = 10;

    public static function canView(): bool
    {
        return DashboardWidget::where('widget_type', 'kpi_card')->where('is_active', true)->exists();
    }

    protected function getStats(): array
    {
        $activeOrders = Order::whereIn('status', ['new', 'in_progress'])->count();
        $monthRevenue = Invoice::where('status', 'paid')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('total_amount');
        $activeVehicles = Vehicle::where('status', 'active')->count();
        $expiringSkzi = ProductSerial::whereNotNull('skzi_expires_at')
            ->where('skzi_expires_at', '<=', now()->addDays(30))
            ->count();

        return [
            Stat::make('Заявки в работе', $activeOrders)
                ->description('Новые и текущие наряды')
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color('warning'),
            Stat::make('Выручка за месяц', number_format((float) $monthRevenue, 0, ',', ' ') . ' ₽')
                ->description('По оплаченным счетам 1С')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),
            Stat::make('Активный автопарк', $activeVehicles . ' ТС')
                ->description('Контрагентов: ' . Company::count())
                ->descriptionIcon('heroicon-m-truck')
                ->color('info'),
            Stat::make('Замена СКЗИ (до 30 дн.)', $expiringSkzi)
                ->description('Требуют плановой замены')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($expiringSkzi > 0 ? 'danger' : 'success'),
        ];
    }
}