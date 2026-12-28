<?php

namespace Modules\Billing\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Filament\Resources\VehicleSubscriptionResource\Pages;
use Modules\Billing\Models\VehicleSubscription;

class VehicleSubscriptionResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = VehicleSubscription::class;
    protected static ?string $navigationIcon = 'heroicon-o-signal';
    protected static ?string $navigationGroup = 'Биллинг и 1С';
    protected static ?string $navigationLabel = 'Подписки ТС';
    protected static ?string $modelLabel = 'Подписка ТС';
    protected static ?string $pluralModelLabel = 'Подписки ТС';
    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('company_id')->label('Контрагент')->relationship('company', 'name')->searchable()->preload()->required(),
            Forms\Components\Select::make('vehicle_id')->label('Транспортное средство')->relationship('vehicle', 'plate_number')->searchable()->preload()->required(),
            Forms\Components\Select::make('tariff_id')->label('Тариф')->relationship('tariff', 'name')->searchable()->preload()->required(),
            Forms\Components\Select::make('status')->label('Статус')->options([
                'active' => 'Активна',
                'paused' => 'Приостановлена',
                'blocked' => 'Заблокирована за неуплату',
            ])->default('active')->required(),
            Forms\Components\TextInput::make('custom_price')->label('Индивидуальная цена (если отличается от тарифа)')->numeric()->prefix('₽'),
            Forms\Components\DatePicker::make('started_at')->label('Дата подключения')->default(now()),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('company.name')->label('Контрагент')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Госномер')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('tariff.name')->label('Тариф'),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $state): string => match ($state) {
                    'active' => 'success',
                    'paused' => 'warning',
                    'blocked' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $state) => match ($state) {
                    'active' => 'Активна',
                    'paused' => 'Пауза',
                    'blocked' => 'Заблокирована',
                    default => $state,
                }),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleSubscriptions::route('/'),
            'create' => Pages\CreateVehicleSubscription::route('/create'),
            'edit' => Pages\EditVehicleSubscription::route('/{record}/edit'),
        ];
    }
}