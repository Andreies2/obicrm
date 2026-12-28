<?php

namespace Modules\Orders\Filament\Portal\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Filament\Portal\Resources\PortalOrderResource\Pages;
use Modules\Orders\Models\Order;
use Modules\Studio\Services\StudioSchemaBuilder;

class PortalOrderResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Order::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Мои заявки';
    protected static ?string $modelLabel = 'Заявка';
    protected static ?string $pluralModelLabel = 'Мои заявки';
    protected static ?int $navigationSort = 20;

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        return parent::getEloquentQuery()
            ->when(! $user?->hasRole('super_admin'), fn (Builder $q) => $q->where('company_id', $user?->company_id ?? 0));
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('vehicle_id')
                ->label('Транспортное средство')
                ->options(fn () => Vehicle::where('company_id', Auth::user()?->company_id ?? 0)->pluck('plate_number', 'id'))
                ->searchable(),
            Forms\Components\DateTimePicker::make('planned_at')
                ->label('Желаемая дата и время'),
            Forms\Components\Textarea::make('description')
                ->label('Описание задачи / неисправности')
                ->required()
                ->rows(4)
                ->columnSpanFull(),
            ...StudioSchemaBuilder::getFormComponents('order', portalOnly: true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('№ заявки')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('vehicle.plate_number')->label('Госномер')->placeholder('—'),
                Tables\Columns\TextColumn::make('status')->label('Статус работ')->badge()->color(fn (string $s) => match ($s) {
                    'new' => 'info',
                    'in_progress' => 'warning',
                    'waiting_payment' => 'gray',
                    'completed' => 'success',
                    'cancelled' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $s) => match ($s) {
                    'new' => 'Принята',
                    'in_progress' => 'В работе',
                    'waiting_payment' => 'Ожидает оплаты',
                    'completed' => 'Выполнена',
                    'cancelled' => 'Отменена',
                    default => $s,
                }),
                Tables\Columns\TextColumn::make('total_amount')->label('Сумма')->money('RUB'),
                Tables\Columns\TextColumn::make('created_at')->label('Создана')->dateTime('d.m.Y H:i'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortalOrders::route('/'),
            'create' => Pages\CreatePortalOrder::route('/create'),
        ];
    }
}