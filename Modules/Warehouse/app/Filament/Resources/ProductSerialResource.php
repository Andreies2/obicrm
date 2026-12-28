<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\ProductSerialResource\Pages;
use Modules\Warehouse\Models\ProductSerial;

class ProductSerialResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = ProductSerial::class;
    protected static ?string $navigationIcon = 'heroicon-o-qr-code';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Серийные номера (СКЗИ / ТО)';
    protected static ?string $modelLabel = 'Серийный номер';
    protected static ?string $pluralModelLabel = 'Серийные номера';
    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Оборудование и серийный номер')->schema([
                Forms\Components\Select::make('product_id')
                    ->label('Модель оборудования')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('serial_number')
                    ->label('Серийный номер (S/N)')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(100),
                Forms\Components\Select::make('status')
                    ->label('Статус')
                    ->options([
                        'in_stock' => 'На складе',
                        'reserved' => 'В резерве',
                        'installed' => 'Установлено на ТС',
                        'broken' => 'Неисправно / Брак',
                    ])
                    ->default('in_stock')
                    ->required(),
            ])->columns(3),

            Forms\Components\Section::make('Местонахождение и привязка к ТС')->schema([
                Forms\Components\Select::make('warehouse_id')
                    ->label('Склад (если на остатке)')
                    ->relationship('warehouse', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('company_id')
                    ->label('Контрагент (если установлено)')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('vehicle_id')
                    ->label('Транспортное средство')
                    ->relationship('vehicle', 'plate_number')
                    ->searchable()
                    ->preload(),
            ])->columns(3),

            Forms\Components\Section::make('Сроки поверки и СКЗИ')->schema([
                Forms\Components\DatePicker::make('calibration_due_at')
                    ->label('Следующая калибровка / поверка'),
                Forms\Components\DatePicker::make('skzi_expires_at')
                    ->label('Срок окончания блока СКЗИ'),
                Forms\Components\Textarea::make('notes')
                    ->label('Примечание')
                    ->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('serial_number')
                    ->label('Серийный №')
                    ->searchable()
                    ->weight('bold')
                    ->copyable(),
                Tables\Columns\TextColumn::make('product.name')
                    ->label('Оборудование')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'in_stock' => 'success',
                        'reserved' => 'warning',
                        'installed' => 'info',
                        'broken' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'in_stock' => 'На складе',
                        'reserved' => 'Резерв',
                        'installed' => 'Установлено',
                        'broken' => 'Брак',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('vehicle.plate_number')
                    ->label('Госномер ТС')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('skzi_expires_at')
                    ->label('Срок СКЗИ')
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn ($state) => $state && $state->isPast() ? 'danger' : ($state && $state->diffInDays(now()) <= 30 ? 'warning' : null)),
                Tables\Columns\TextColumn::make('calibration_due_at')
                    ->label('Калибровка до')
                    ->date('d.m.Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'in_stock' => 'На складе',
                        'reserved' => 'Резерв',
                        'installed' => 'Установлено',
                        'broken' => 'Брак',
                    ]),
                Tables\Filters\SelectFilter::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductSerials::route('/'),
            'create' => Pages\CreateProductSerial::route('/create'),
            'edit' => Pages\EditProductSerial::route('/{record}/edit'),
        ];
    }
}