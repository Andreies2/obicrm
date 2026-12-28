<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\ProductResource\Pages;
use Modules\Warehouse\Models\Product;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Номенклатура и услуги';
    protected static ?string $modelLabel = 'Позиция';
    protected static ?string $pluralModelLabel = 'Номенклатура и услуги';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('sku')->label('Артикул / Код')->maxLength(100),
            Forms\Components\TextInput::make('name')->label('Наименование')->placeholder('Блок СКЗИ НКМ-2.11 / Калибровка тахографа')->required()->maxLength(255),
            Forms\Components\Select::make('item_type')->label('Тип позиции')->options([
                'product' => 'Товар / Расходник',
                'serial' => 'Серийное оборудование (СКЗИ, тахограф, ДУТ)',
                'service' => 'Услуга / Работа',
            ])->default('product')->required(),
            Forms\Components\TextInput::make('unit')->label('Ед. изм.')->default('шт')->required()->maxLength(20),
            Forms\Components\TextInput::make('purchase_price')->label('Закупочная цена (₽)')->numeric()->default(0)->prefix('₽'),
            Forms\Components\TextInput::make('retail_price')->label('Розничная цена (₽)')->numeric()->default(0)->prefix('₽'),
            Forms\Components\TextInput::make('min_stock_alert')->label('Минимальный остаток для уведомления')->numeric()->default(0),
            Forms\Components\Textarea::make('description')->label('Описание')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sku')->label('Артикул')->searchable(),
                Tables\Columns\TextColumn::make('name')->label('Наименование')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('item_type')->label('Тип')->badge()->formatStateUsing(fn (string $state) => match ($state) {
                    'product' => 'Товар',
                    'serial' => 'Серийный',
                    'service' => 'Услуга',
                    default => $state,
                }),
                Tables\Columns\TextColumn::make('purchase_price')->label('Закуп')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('retail_price')->label('Розница')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('unit')->label('Ед.'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('item_type')->label('Тип')->options([
                    'product' => 'Товар',
                    'serial' => 'Серийный',
                    'service' => 'Услуга',
                ]),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}