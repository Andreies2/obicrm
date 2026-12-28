<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\ProductTypeResource\Pages;
use Modules\Warehouse\Models\ProductType;

class ProductTypeResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = ProductType::class;
    protected static ?string $navigationIcon = 'heroicon-o-swatch';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Типы позиций';
    protected static ?string $modelLabel = 'Тип позиции';
    protected static ?string $pluralModelLabel = 'Типы позиций номенклатуры';
    protected static ?int $navigationSort = 15;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные параметры типа')->schema([
                Forms\Components\TextInput::make('name')->label('Название типа')->placeholder('Например: Оборудование, Запчасти, Датчики ДУТ')->required(),
                Forms\Components\TextInput::make('code')->label('Системный код (латиницей)')->placeholder('equipment')->required()->unique(ignoreRecord: true),
                Forms\Components\Select::make('badge_color')->label('Цвет метки в списках')->options([
                    'info' => 'Синий (Оборудование)',
                    'danger' => 'Красный (СКЗИ / Критичное)',
                    'warning' => 'Янтарный (Запчасти)',
                    'success' => 'Зелёный (Товары)',
                    'primary' => 'Основной (Услуги)',
                    'gray' => 'Серый (Расходники)',
                ])->default('info')->required(),
                Forms\Components\TextInput::make('sort_order')->label('Порядок сортировки')->numeric()->default(10),
            ])->columns(2),

            Forms\Components\Section::make('Логика складского и серийного учёта')->schema([
                Forms\Components\Toggle::make('track_stock')->label('Вести количественный остаток на складах')->default(true),
                Forms\Components\Toggle::make('requires_serial')->label('Требовать серийный номер при оприходовании/монтаже')->default(false),
                Forms\Components\Toggle::make('has_expiration')->label('Контролировать срок действия / поверки')->default(false),
            ])->columns(3),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('№')->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Тип позиции')->badge()->color(fn (ProductType $record) => $record->badge_color ?? 'info')->searchable(),
                Tables\Columns\TextColumn::make('code')->label('Код'),
                Tables\Columns\IconColumn::make('track_stock')->label('Учёт остатков')->boolean(),
                Tables\Columns\IconColumn::make('requires_serial')->label('Серийный №')->boolean(),
                Tables\Columns\IconColumn::make('has_expiration')->label('Срок действия')->boolean(),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label('Позиций в каталоге'),
            ])
            ->defaultSort('sort_order')
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductTypes::route('/'),
            'create' => Pages\CreateProductType::route('/create'),
            'edit' => Pages\EditProductType::route('/{record}/edit'),
        ];
    }
}