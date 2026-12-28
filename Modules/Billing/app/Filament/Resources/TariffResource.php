<?php

namespace Modules\Billing\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Filament\Resources\TariffResource\Pages;
use Modules\Billing\Models\Tariff;

class TariffResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Tariff::class;
    protected static ?string $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationGroup = 'Биллинг и 1С';
    protected static ?string $navigationLabel = 'Тарифы мониторинга';
    protected static ?string $modelLabel = 'Тариф';
    protected static ?string $pluralModelLabel = 'Тарифы';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Название тарифа')->placeholder('Базовый ГЛОНАСС / Omnicomm + ДУТ')->required(),
            Forms\Components\TextInput::make('monthly_price')->label('Цена за 1 ТС в месяц (₽)')->numeric()->required()->prefix('₽'),
            Forms\Components\Select::make('billing_mode')->label('Режим списания')->options([
                'monthly' => 'Помесячно (1-го числа)',
                'daily' => 'Посуточно',
            ])->default('monthly')->required(),
            Forms\Components\Textarea::make('description')->label('Описание')->columnSpanFull(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('monthly_price')->label('Абонплата / мес')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('billing_mode')->label('Списание')->formatStateUsing(fn (string $s) => $s === 'monthly' ? 'Помесячно' : 'Посуточно'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTariffs::route('/'),
            'create' => Pages\CreateTariff::route('/create'),
            'edit' => Pages\EditTariff::route('/{record}/edit'),
        ];
    }
}