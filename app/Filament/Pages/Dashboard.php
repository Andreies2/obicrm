<?php

namespace App\Filament\Pages;

use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Modules\Analytics\Filament\Resources\DashboardWidgetResource;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('configure_widgets')
                ->label('Настроить виджеты и графики')
                ->icon('heroicon-o-squares-plus')
                ->color('gray')
                ->url(fn () => DashboardWidgetResource::getUrl('index')),
        ];
    }
}