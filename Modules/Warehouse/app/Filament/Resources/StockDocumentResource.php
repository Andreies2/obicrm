<?php

namespace Modules\Warehouse\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Warehouse\Filament\Resources\StockDocumentResource\Pages;
use Modules\Warehouse\Models\StockDocument;

class StockDocumentResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = StockDocument::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-duplicate';
    protected static ?string $navigationGroup = 'Склад и оборудование';
    protected static ?string $navigationLabel = 'Складские документы';
    protected static ?string $modelLabel = 'Складской документ';
    protected static ?string $pluralModelLabel = 'Складские документы';
    protected static ?int $navigationSort = 40;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Реквизиты документа')->schema([
                Forms\Components\TextInput::make('number')
                    ->label('Номер документа')
                    ->default(fn () => 'СКЛ-' . now()->format('Ymd-His'))
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('type')
                    ->label('Тип операции')
                    ->options([
                        'receipt' => 'Оприходование от поставщика',
                        'transfer' => 'Перемещение между складами / мастеру',
                        'write_off' => 'Списание / Установка на ТС',
                        'inventory' => 'Инвентаризация',
                    ])
                    ->required()
                    ->live(),
                Forms\Components\Select::make('from_warehouse_id')
                    ->label('Склад-отправитель')
                    ->relationship('fromWarehouse', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('to_warehouse_id')
                    ->label('Склад-получатель')
                    ->relationship('toWarehouse', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Textarea::make('notes')
                    ->label('Основание / Примечание')
                    ->columnSpanFull(),
            ])->columns(2),

            Forms\Components\Section::make('Состав документа')->schema([
                Forms\Components\Repeater::make('items')
                    ->label('Позиции и серийные блоки')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Номенклатура')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpan(2),
                        Forms\Components\Select::make('serial_id')
                            ->label('Серийный № (если есть)')
                            ->relationship('serial', 'serial_number')
                            ->searchable()
                            ->preload()
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Кол-во')
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\TextInput::make('price')
                            ->label('Цена (₽)')
                            ->numeric()
                            ->default(0)
                            ->prefix('₽'),
                    ])
                    ->columns(6)
                    ->defaultItems(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->label('Номер')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Операция')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'receipt' => 'Оприходование',
                        'transfer' => 'Перемещение',
                        'write_off' => 'Списание',
                        'inventory' => 'Инвентаризация',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('fromWarehouse.name')
                    ->label('Откуда')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('toWarehouse.name')
                    ->label('Куда')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'posted' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        'draft' => 'Черновик',
                        'posted' => 'Проведён',
                        'cancelled' => 'Отменён',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('posted_at')
                    ->label('Проведён')
                    ->dateTime('d.m.Y H:i')
                    ->placeholder('—'),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('post')
                    ->label('Провести')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (StockDocument $record) => $record->status === 'draft')
                    ->action(function (StockDocument $record) {
                        $record->post();
                        Notification::make()->title('Документ проведён, остатки обновлены')->success()->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn (StockDocument $record) => $record->status === 'draft'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStockDocuments::route('/'),
            'create' => Pages\CreateStockDocument::route('/create'),
            'edit' => Pages\EditStockDocument::route('/{record}/edit'),
        ];
    }
}