<?php

namespace Modules\Fleet\Filament\Portal\Resources;

use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Fleet\Filament\Portal\Resources\PortalVehicleResource\Pages;
use Modules\Fleet\Models\Vehicle;
use Modules\Studio\Services\StudioSchemaBuilder;

class PortalVehicleResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Vehicle::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?string $navigationLabel = 'Мой автопарк';
    protected static ?string $modelLabel = 'Транспортное средство';
    protected static ?string $pluralModelLabel = 'Мой автопарк';
    protected static ?int $navigationSort = 10;

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        return parent::getEloquentQuery()
            ->when(! $user?->hasRole('super_admin'), fn (Builder $q) => $q->where('company_id', $user?->company_id ?? 0));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('plate_number')->label('Госномер')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('brand')->label('Марка / Модель')->formatStateUsing(fn (Vehicle $r) => trim("{$r->brand} {$r->model}"))->searchable(),
                Tables\Columns\TextColumn::make('telematics_provider')->label('Мониторинг')->badge()->formatStateUsing(fn (?string $s) => match ($s) {
                    'glonassoft' => 'Глонассофт',
                    'omnicomm' => 'Omnicomm',
                    default => 'Не подключен',
                }),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $s) => match ($s) {
                    'active' => 'success',
                    'service' => 'warning',
                    'blocked' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $s) => match ($s) {
                    'active' => 'Активен',
                    'service' => 'На обслуживании',
                    'blocked' => 'Заблокирован',
                    default => $s,
                }),
                Tables\Columns\TextColumn::make('last_seen_at')->label('Последняя связь')->dateTime('d.m.Y H:i')->placeholder('—'),
                ...StudioSchemaBuilder::getTableColumns('vehicle', portalOnly: true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortalVehicles::route('/'),
        ];
    }
}