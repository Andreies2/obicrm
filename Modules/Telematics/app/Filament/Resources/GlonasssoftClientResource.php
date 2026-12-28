<?php

namespace Modules\Telematics\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Telematics\Filament\Resources\GlonasssoftClientResource\Pages;
use Modules\Telematics\Models\GlonasssoftClient;
use Modules\Telematics\Services\GlonasssoftClientSyncService;

class GlonasssoftClientResource extends Resource
{
    protected static ?string $model = GlonasssoftClient::class;
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $navigationGroup = 'Справочники и клиенты';
    protected static ?string $navigationLabel = 'Контрагенты ГЛОНАССSoft';
    protected static ?string $modelLabel = 'клиент ГЛОНАССSoft';
    protected static ?string $pluralModelLabel = 'Контрагенты ГЛОНАССSoft';
    protected static ?int $navigationSort = 15;

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Учётная запись клиента в ГЛОНАССSoft')->schema(array(
                Forms\Components\TextInput::make('name')
                    ->label('Наименование клиента')
                    ->required(),

                Forms\Components\Select::make('company_id')
                    ->label('Связанный контрагент в ObiCRM')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('agent_id')
                    ->label('UUID клиента (agentId)')
                    ->readOnly(),

                Forms\Components\TextInput::make('inn')
                    ->label('ИНН'),

                Forms\Components\TextInput::make('glonasssoft_login')
                    ->label('Логин в ГЛОНАССSoft')
                    ->prefixIcon('heroicon-o-user'),

                Forms\Components\TextInput::make('glonasssoft_password')
                    ->label('Пароль в ГЛОНАССSoft')
                    ->password()
                    ->revealable()
                    ->prefixIcon('heroicon-o-key'),

                Forms\Components\TextInput::make('vehicles_count')
                    ->label('Активных объектов (ТС)')
                    ->numeric(),

                Forms\Components\TextInput::make('recycled_vehicles_count')
                    ->label('Объектов в корзине')
                    ->numeric(),

                Forms\Components\TextInput::make('balance')
                    ->label('Баланс в ГЛОНАССSoft (₽)')
                    ->numeric(),

                Forms\Components\Toggle::make('is_blocked')
                    ->label('Клиент заблокирован в ГЛОНАССSoft'),
            ))->columns(2),

            Forms\Components\Section::make('Реквизиты и пользователи ГЛОНАССSoft')->schema(array(
                Forms\Components\TextInput::make('full_name')->label('Полное наименование'),
                Forms\Components\TextInput::make('director')->label('Руководитель'),
                Forms\Components\TextInput::make('email')->label('Email'),
                Forms\Components\TextInput::make('address')->label('Адрес'),
                Forms\Components\Repeater::make('users_list')
                    ->label('Пользователи клиента в ГЛОНАССSoft')
                    ->schema(array(
                        Forms\Components\TextInput::make('login')->label('Логин')->readOnly(),
                        Forms\Components\TextInput::make('firstName')->label('Имя')->readOnly(),
                        Forms\Components\TextInput::make('lastName')->label('Фамилия')->readOnly(),
                        Forms\Components\TextInput::make('email')->label('Email')->readOnly(),
                    ))
                    ->columns(4)
                    ->addable(false)
                    ->deletable(false)
                    ->columnSpanFull(),
            ))->columns(2),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('name')
                    ->label('Клиент ГЛОНАССSoft')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (GlonasssoftClient $r) => $r->inn ? "ИНН: {$r->inn}" : $r->agent_id),

                Tables\Columns\TextColumn::make('glonasssoft_login')
                    ->label('Логин ГЛОНАССSoft')
                    ->searchable()
                    ->copyable()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('glonasssoft_password')
                    ->label('Пароль')
                    ->formatStateUsing(fn (?string $state) => filled($state) ? $state : 'Не задан')
                    ->copyable()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('vehicles_count')
                    ->label('Объектов (ТС)')
                    ->alignCenter()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('balance')
                    ->label('Баланс')
                    ->money('RUB')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_blocked')
                    ->label('Заблокирован')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('success'),
            ))
            ->actions(array(
                Tables\Actions\Action::make('push_to_billing')
                    ->label('В абонплату')
                    ->icon('heroicon-o-calculator')
                    ->color('primary')
                    ->action(function (GlonasssoftClient $record): void {
                        $sub = GlonasssoftClientSyncService::pushToSubscriptionBilling($record);
                        Notification::make()
                            ->title('Перенесено в расчёт абонплаты')
                            ->body("{$record->name}: {$sub->own_vehicles_count} осн. ТС, сумма {$sub->monthly_total} ₽/мес")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('block_client')
                    ->label('Заблокировать')
                    ->icon('heroicon-o-lock-closed')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (GlonasssoftClient $record) => ! $record->is_blocked)
                    ->action(function (GlonasssoftClient $record): void {
                        $res = GlonasssoftClientSyncService::toggleClientBlock($record, true);
                        Notification::make()
                            ->title($res['ok'] ? 'Клиент заблокирован' : 'Ошибка')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'warning' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\Action::make('unblock_client')
                    ->label('Разблокировать')
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (GlonasssoftClient $record) => $record->is_blocked)
                    ->action(function (GlonasssoftClient $record): void {
                        $res = GlonasssoftClientSyncService::toggleClientBlock($record, false);
                        Notification::make()
                            ->title($res['ok'] ? 'Клиент разблокирован' : 'Ошибка')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\EditAction::make()->label('Карточка'),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListGlonasssoftClients::route('/'),
            'create' => Pages\CreateGlonasssoftClient::route('/create'),
            'edit' => Pages\EditGlonasssoftClient::route('/{record}/edit'),
        );
    }
}