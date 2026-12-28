<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\ProductResource\Pages;
use Modules\Warehouse\Models\Product;
use Modules\Warehouse\Models\ProductType;

class ProductResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Номенклатура и услуги';
    protected static ?string $modelLabel = 'Позиция номенклатуры';
    protected static ?string $pluralModelLabel = 'Номенклатура и услуги';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Карточка позиции')->schema([
                Forms\Components\Select::make('product_type_id')
                    ->label('Тип позиции')
                    ->relationship('productType', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live()
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')->label('Название типа')->required(),
                        Forms\Components\TextInput::make('code')->label('Системный код (латиницей)')->required(),
                        Forms\Components\Select::make('badge_color')->label('Цвет метки')->options([
                            'info' => 'Синий (Оборудование)',
                            'danger' => 'Красный (СКЗИ)',
                            'warning' => 'Янтарный (Запчасти)',
                            'success' => 'Зелёный (Товары)',
                            'primary' => 'Основной (Услуги)',
                            'gray' => 'Серый (Расходники)',
                        ])->default('info'),
                        Forms\Components\Toggle::make('track_stock')->label('Вести складской остаток')->default(true),
                        Forms\Components\Toggle::make('requires_serial')->label('Требовать серийный номер')->default(false),
                        Forms\Components\Toggle::make('has_expiration')->label('Контролировать срок СКЗИ/поверки')->default(false),
                    ]),
                Forms\Components\TextInput::make('name')->label('Наименование')->required()->maxLength(255),
                Forms\Components\TextInput::make('sku')->label('Артикул / Код 1С')->maxLength(100),
                Forms\Components\TextInput::make('unit')->label('Ед. измерения')->default('шт')->required(),
                Forms\Components\Placeholder::make('type_logic_hint')
                    ->label('Логика выбранного типа')
                    ->content(function (Forms\Get $get): string {
                        $pt = ProductType::find($get('product_type_id'));
                        if (! $pt) {
                            return 'Выберите тип позиции для отображения правил учёта.';
                        }
                        $rules = [];
                        $rules[] = $pt->track_stock ? 'Ведётся остаток на складах' : 'Без складского остатка (услуга)';
                        if ($pt->requires_serial) {
                            $rules[] = 'Обязателен серийный номер';
                        }
                        if ($pt->has_expiration) {
                            $rules[] = 'Контроль срока СКЗИ/поверки';
                        }
                        return implode(' • ', $rules);
                    })
                    ->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Цены, остатки и мотивация')->schema([
                Forms\Components\TextInput::make('price')->label('Цена продажи (₽)')->numeric()->default(0)->required(),
                Forms\Components\TextInput::make('purchase_price')->label('Закупочная цена (₽)')->numeric()->default(0),
                Forms\Components\TextInput::make('min_stock_alert')->label('Минимальный остаток (порог)')->numeric()->default(0),
                Forms\Components\TextInput::make('master_bonus')->label('Бонус мастеру за монтаж/услугу (₽)')->numeric()->default(0),
                Forms\Components\Textarea::make('description')->label('Описание / Характеристики')->rows(2)->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('productType.name')
                    ->label('Тип позиции')
                    ->badge()
                    ->color(fn (Product $record) => $record->productType?->badge_color ?? 'info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sku')->label('Артикул')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('name')->label('Наименование')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('stock_summary')
                    ->label('Остатки по складам')
                    ->color(fn (Product $record) => ($record->productType?->track_stock && $record->min_stock_alert > 0 && $record->total_stock <= $record->min_stock_alert) ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('price')->label('Цена')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('master_bonus')->label('Бонус мастера')->money('RUB'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('product_type_id')
                    ->label('Тип позиции')
                    ->relationship('productType', 'name'),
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