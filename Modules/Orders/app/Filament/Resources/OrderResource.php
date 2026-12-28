<?php

namespace Modules\Orders\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Orders\Filament\Resources\OrderResource\Pages;
use Modules\Orders\Models\Order;
use Modules\Studio\Services\StudioSchemaBuilder;
use Modules\Warehouse\Models\Product;

class OrderResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Order::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Заявки и работы';
    protected static ?string $navigationLabel = 'Заявки и наряды';
    protected static ?string $modelLabel = 'Заявка';
    protected static ?string $pluralModelLabel = 'Заявки и наряды';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные данные заявки')->schema([
                Forms\Components\TextInput::make('number')
                    ->label('Номер заявки')
                    ->default(fn () => 'З-' . now()->format('Y') . '-' . str_pad((string) (Order::max('id') + 1), 5, '0', STR_PAD_LEFT))
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('company_id')
                    ->label('Контрагент')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                Forms\Components\Select::make('vehicle_id')
                    ->label('Транспортное средство')
                    ->relationship('vehicle', 'plate_number')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('assigned_user_id')
                    ->label('Мастер / Исполнитель')
                    ->relationship('assignedUser', 'name')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('status')
                    ->label('Статус работ')
                    ->options([
                        'new' => 'Новая',
                        'in_progress' => 'В работе',
                        'waiting_payment' => 'Ожидает оплаты',
                        'completed' => 'Выполнена',
                        'cancelled' => 'Отменена',
                    ])
                    ->default('new')
                    ->required(),
                Forms\Components\Select::make('payment_status')
                    ->label('Статус оплаты')
                    ->options([
                        'unpaid' => 'Не оплачена',
                        'invoice_sent' => 'Счёт выставлен',
                        'under_review' => 'На проверке',
                        'paid' => 'Оплачена',
                    ])
                    ->default('unpaid')
                    ->required(),
                Forms\Components\DateTimePicker::make('planned_at')
                    ->label('Плановая дата и время выезда'),
                Forms\Components\Select::make('source')
                    ->label('Источник')
                    ->options([
                        'admin' => 'Админ-панель',
                        'portal' => 'Портал клиента',
                        'mobile_api' => 'Мобильное приложение',
                        'email' => 'Почта',
                        'bot' => 'Бот (TG / MAX / VK)',
                    ])
                    ->default('admin'),
                Forms\Components\Textarea::make('description')
                    ->label('Описание задачи / неисправности')
                    ->columnSpanFull(),
            ])->columns(2),

                        Forms\Components\Section::make('Дополнительные поля заявки')
                ->visible(fn () => count(StudioSchemaBuilder::getFormComponents('order')) > 0)
                ->schema(fn () => StudioSchemaBuilder::getFormComponents('order'))
                ->columns(2),
            Forms\Components\Section::make('Состав работ и установленного оборудования')->schema([
                Forms\Components\Repeater::make('items')
                    ->label('Услуги и оборудование')
                    ->relationship()
                    ->schema([
                        Forms\Components\Select::make('product_id')
                            ->label('Услуга / Товар')
                            ->relationship('product', 'name')
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state && ($product = Product::find($state))) {
                                    $set('name', $product->name);
                                    $set('unit_price', $product->retail_price);
                                }
                            })
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('name')
                            ->label('Наименование в наряде')
                            ->required()
                            ->columnSpan(2),
                        Forms\Components\Select::make('serial_id')
                            ->label('Серийный № (СКЗИ / ТО)')
                            ->relationship('serial', 'serial_number')
                            ->searchable()
                            ->preload()
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Кол-во')
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\TextInput::make('unit_price')
                            ->label('Цена (₽)')
                            ->numeric()
                            ->default(0)
                            ->prefix('₽')
                            ->required(),
                    ])
                    ->columns(8)
                    ->defaultItems(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('№ заявки')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('company.name')->label('Контрагент')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Госномер')->searchable()->placeholder('—'),
                Tables\Columns\TextColumn::make('assignedUser.name')->label('Мастер')->placeholder('Не назначен'),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $state): string => match ($state) {
                    'new' => 'info',
                    'in_progress' => 'warning',
                    'waiting_payment' => 'gray',
                    'completed' => 'success',
                    'cancelled' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $state) => match ($state) {
                    'new' => 'Новая',
                    'in_progress' => 'В работе',
                    'waiting_payment' => 'Ожидает оплаты',
                    'completed' => 'Выполнена',
                    'cancelled' => 'Отменена',
                    default => $state,
                }),
                Tables\Columns\TextColumn::make('total_amount')->label('Сумма')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('master_bonus_amount')->label('Бонус мастера')->money('RUB')->sortable(),
                ...StudioSchemaBuilder::getTableColumns('order'),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Закрыть наряд')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record) => $record->status !== 'completed')
                    ->action(function (Order $record) {
                        $record->recalculateTotals(markCompleted: true);
                        Notification::make()->title('Наряд закрыт, бонус начислен, оборудование привязано к ТС')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}