<?php

namespace Modules\Analytics\Filament\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Modules\Analytics\Models\DashboardWidget;
use Modules\Warehouse\Models\ProductSerial;

class ExpiringSkziTableWidget extends BaseWidget
{
    protected static ?int $sort = 40;
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        return DashboardWidget::where('widget_type', 'expiring_skzi_table')->where('is_active', true)->exists();
    }

    public function getTableHeading(): ?string
    {
        return DashboardWidget::where('widget_type', 'expiring_skzi_table')->where('is_active', true)->value('title')
            ?? 'Ближайшие сроки замены СКЗИ и калибровки';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProductSerial::with(['product', 'company', 'vehicle'])
                    ->where(function ($q) {
                        $q->whereNotNull('skzi_expires_at')->where('skzi_expires_at', '<=', now()->addDays(45))
                          ->orWhere(function ($q2) {
                              $q2->whereNotNull('calibration_due_at')->where('calibration_due_at', '<=', now()->addDays(45));
                          });
                    })
                    ->orderBy('skzi_expires_at')
            )
            ->columns([
                Tables\Columns\TextColumn::make('serial_number')->label('Серийный №')->weight('bold')->copyable(),
                Tables\Columns\TextColumn::make('product.name')->label('Оборудование'),
                Tables\Columns\TextColumn::make('company.name')->label('Контрагент')->placeholder('На складе'),
                Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Госномер ТС')->placeholder('—'),
                Tables\Columns\TextColumn::make('skzi_expires_at')->label('Срок СКЗИ')->date('d.m.Y')->color('danger'),
                Tables\Columns\TextColumn::make('calibration_due_at')->label('Калибровка до')->date('d.m.Y')->color('warning'),
            ])
            ->paginated([5, 10]);
    }
}