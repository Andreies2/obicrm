<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\WarehouseResource\Pages;
use Modules\Warehouse\Models\Warehouse;

class WarehouseResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Warehouse::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Склады';
    protected static ?string $modelLabel = 'Склад';
    protected static ?string $pluralModelLabel = 'Склады';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Название склада')->placeholder('Основной склад / Бригада №1')->required()->maxLength(255),
            Forms\Components\Select::make('type')->label('Тип склада')->options([
                'main' => 'Основной склад',
                'mobile_brigade' => 'Личный склад мастера / Бригада',
                'defect' => 'Изолятор брака / Ремонт',
            ])->default('main')->required(),
            Forms\Components\Select::make('responsible_user_id')->label('Ответственный сотрудник')->relationship('responsible', 'name')->searchable()->preload(),
            Forms\Components\Textarea::make('notes')->label('Примечание')->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('type')->label('Тип')->badge()->formatStateUsing(fn (string $state) => match ($state) {
                    'main' => 'Основной',
                    'mobile_brigade' => 'Склад мастера',
                    'defect' => 'Брак / Ремонт',
                    default => $state,
                }),
                Tables\Columns\TextColumn::make('responsible.name')->label('Ответственный'),
                Tables\Columns\TextColumn::make('serials_count')->counts('serials')->label('Блоков на остатке'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWarehouses::route('/'),
            'create' => Pages\CreateWarehouse::route('/create'),
            'edit' => Pages\EditWarehouse::route('/{record}/edit'),
        ];
    }
}