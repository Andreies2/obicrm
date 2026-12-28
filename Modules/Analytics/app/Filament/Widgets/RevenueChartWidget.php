<?php

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Models\DashboardWidget;
use Modules\Billing\Models\Invoice;

class RevenueChartWidget extends ChartWidget
{
    protected static ?int $sort = 20;

    public static function canView(): bool
    {
        return DashboardWidget::where('widget_type', 'line_chart')->where('is_active', true)->exists();
    }

    public function getHeading(): ?string
    {
        return DashboardWidget::where('widget_type', 'line_chart')->where('is_active', true)->value('title')
            ?? 'Динамика выручки по месяцам (₽)';
    }

    protected function getData(): array
    {
        $labels = [];
        $values = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $labels[] = $date->translatedFormat('M Y');
            $sum = Invoice::where('status', 'paid')
                ->whereYear('paid_at', $date->year)
                ->whereMonth('paid_at', $date->month)
                ->sum('total_amount');
            $values[] = (float) $sum;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Оплачено (₽)',
                    'data' => $values,
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}