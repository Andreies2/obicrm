<?php

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Models\DashboardWidget;
use Modules\Orders\Models\Order;

class OrdersFunnelChartWidget extends ChartWidget
{
    protected static ?int $sort = 30;

    public static function canView(): bool
    {
        return DashboardWidget::where('widget_type', 'funnel_chart')->where('is_active', true)->exists();
    }

    public function getHeading(): ?string
    {
        return DashboardWidget::where('widget_type', 'funnel_chart')->where('is_active', true)->value('title')
            ?? 'Воронка заявок по статусам';
    }

    protected function getData(): array
    {
        $statuses = [
            'new' => 'Новые',
            'in_progress' => 'В работе',
            'waiting_payment' => 'Ожидают оплаты',
            'completed' => 'Выполнены',
            'cancelled' => 'Отменены',
        ];

        $counts = [];
        foreach (array_keys($statuses) as $code) {
            $counts[] = Order::where('status', $code)->count();
        }

        return [
            'datasets' => [
                [
                    'label' => 'Количество заявок',
                    'data' => $counts,
                    'backgroundColor' => ['#3b82f6', '#f59e0b', '#6b7280', '#10b981', '#ef4444'],
                ],
            ],
            'labels' => array_values($statuses),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}