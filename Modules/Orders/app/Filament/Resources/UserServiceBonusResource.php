<?php

namespace Modules\Orders\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Orders\Filament\Resources\UserServiceBonusResource\Pages;
use Modules\Orders\Models\UserServiceBonus;

class UserServiceBonusResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = UserServiceBonus::class;
    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar';
    protected static ?string $navigationGroup = 'Заявки и работы';
    protected static ?string $navigationLabel = 'Бонусы сотрудников';
    protected static ?string $modelLabel = 'Ставка бонуса';
    protected static ?string $pluralModelLabel = 'Бонусы сотрудников';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('user_id')
                ->label('Сотрудник / Мастер')
                ->relationship('user', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('product_id')
                ->label('Услуга / Работа (пусто = базовая ставка на всё)')
                ->relationship('product', 'name')
                ->searchable()
                ->preload(),
            Forms\Components\Select::make('bonus_type')
                ->label('Тип расчёта')
                ->options([
                    'percent' => 'Процент от суммы работы (%)',
                    'fixed' => 'Фиксированная сумма за единицу (₽)',
                ])
                ->default('percent')
                ->required(),
            Forms\Components\TextInput::make('bonus_value')
                ->label('Размер бонуса (% или ₽)')
                ->numeric()
                ->required(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')->label('Сотрудник')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('product.name')->label('Услуга')->placeholder('Базовая ставка (все работы)'),
                Tables\Columns\TextColumn::make('bonus_type')->label('Тип')->badge()->formatStateUsing(fn (string $state) => $state === 'percent' ? 'Процент (%)' : 'Фикс (₽)'),
                Tables\Columns\TextColumn::make('bonus_value')->label('Ставка')->formatStateUsing(fn (UserServiceBonus $r) => $r->bonus_type === 'percent' ? "{$r->bonus_value}%" : "{$r->bonus_value} ₽"),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserServiceBonuses::route('/'),
            'create' => Pages\CreateUserServiceBonus::route('/create'),
            'edit' => Pages\EditUserServiceBonus::route('/{record}/edit'),
        ];
    }
}