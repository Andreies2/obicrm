<?php

namespace Modules\Telematics\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Telematics\Filament\Resources\TelematicsAccountResource\Pages;
use Modules\Telematics\Models\TelematicsAccount;
use Modules\Telematics\Services\GlonasssoftApiService;

class TelematicsAccountResource extends Resource
{
    protected static ?string $model = TelematicsAccount::class;
    protected static ?string $navigationIcon = 'heroicon-o-rss';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Серверы телематики';
    protected static ?string $modelLabel = 'сервер телематики';
    protected static ?string $pluralModelLabel = 'Серверы телематики (ГЛОНАССSoft / Wialon)';

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Подключение к серверу мониторинга (REST API)')->schema(array(
                Forms\Components\TextInput::make('name')
                    ->label('Название подключения')
                    ->placeholder('Например: ГЛОНАССSoft Основной (ХМАО)')
                    ->required(),

                Forms\Components\Select::make('driver')
                    ->label('Платформа телематики')
                    ->options(array(
                        'glonasssoft' => 'ГЛОНАССSoft (REST API v3)',
                        'wialon' => 'Wialon Hosting / Local',
                        'fort' => 'Fort Monitor',
                        'autograf' => 'АвтоГРАФ',
                        'custom' => 'Другой сервер (REST API)',
                    ))
                    ->default('glonasssoft')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get): void {
                        if ($state === 'glonasssoft' && blank($get('server_url'))) {
                            $set('server_url', 'https://regions.glonasssoft.ru');
                        }
                    })
                    ->required(),

                Forms\Components\TextInput::make('server_url')
                    ->label('Адрес сервера (Base URL)')
                    ->placeholder('https://regions.glonasssoft.ru')
                    ->default('https://regions.glonasssoft.ru')
                    ->helperText('Для ГЛОНАССSoft укажите https://regions.glonasssoft.ru или адрес вашего локального сервера.')
                    ->required(),

                Forms\Components\TextInput::make('poll_interval_minutes')
                    ->label('Интервал автоопроса (мин.)')
                    ->numeric()
                    ->default(5)
                    ->minValue(1),

                Forms\Components\TextInput::make('login')
                    ->label('Логин API (для ГЛОНАССSoft / Fort)')
                    ->placeholder('Логин учётной записи диспетчера'),

                Forms\Components\TextInput::make('password')
                    ->label('Пароль API')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->helperText('При проверке подключения система автоматически получит токен сессии AuthId (X-Auth).'),

                Forms\Components\Textarea::make('api_token')
                    ->label('Токен сессии (AuthId / X-Auth / Wialon Token)')
                    ->rows(2)
                    ->helperText('Заполняется автоматически при входе по логину/паролю ГЛОНАССSoft или вводится вручную.')
                    ->columnSpanFull(),

                Forms\Components\Toggle::make('auto_create_vehicles')
                    ->label('Автоматически создавать новые карточки ТС при синхронизации')
                    ->default(false),

                Forms\Components\Toggle::make('is_active')
                    ->label('Интеграция активна')
                    ->default(true),
            ))->columns(2),
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('driver')->label('Система')->badge()->formatStateUsing(fn (?string $state) => match ($state) {
                    'glonasssoft' => 'ГЛОНАССSoft',
                    'wialon' => 'Wialon',
                    'fort' => 'Fort Monitor',
                    'autograf' => 'АвтоГРАФ',
                    default => $state,
                }),
                Tables\Columns\TextColumn::make('server_url')->label('Сервер')->color('gray'),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
                Tables\Columns\TextColumn::make('last_sync_at')->label('Последний опрос')->dateTime('d.m.Y H:i')->placeholder('Не запускался'),
                Tables\Columns\TextColumn::make('last_sync_status')->label('Статус проверки / синхронизации')->wrap()->color('gray'),
            ))
            ->actions(array(
                Tables\Actions\Action::make('seamless_login')
                    ->label('Войти в СМТ (Без пароля)')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('warning')
                    ->visible(fn (TelematicsAccount $record) => $record->driver === 'glonasssoft')
                    ->url(function (TelematicsAccount $record): string {
                        $baseUrl = rtrim((string) ($record->server_url ?: 'https://regions.glonasssoft.ru'), '/');
                        $auth = GlonasssoftApiService::checkOrRefreshToken($record);
                        $token = $auth['token'] ?? trim((string) $record->api_token);
                        return $token !== '' ? "{$baseUrl}/login?authId={$token}" : $baseUrl;
                    }, shouldOpenInNewTab: true),

                Tables\Actions\Action::make('test_connection')
                    ->label('Проверить подключение')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (TelematicsAccount $record): void {
                        $res = GlonasssoftApiService::testConnection($record);
                        Notification::make()
                            ->title($res['ok'] ? 'Соединение установлено' : 'Ошибка подключения')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\Action::make('sync_agents')
                    ->label('Импорт клиентов')
                    ->icon('heroicon-o-building-office-2')
                    ->color('primary')
                    ->visible(fn (TelematicsAccount $record) => $record->driver === 'glonasssoft')
                    ->action(function (TelematicsAccount $record): void {
                        $res = GlonasssoftApiService::syncAgents($record);
                        Notification::make()
                            ->title($res['ok'] ? 'Клиенты синхронизированы' : 'Ошибка загрузки клиентов')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\Action::make('sync_now')
                    ->label('Синхронизировать ТС')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->action(function (TelematicsAccount $record): void {
                        $res = GlonasssoftApiService::syncVehicles($record);
                        Notification::make()
                            ->title($res['ok'] ? 'Синхронизация завершена' : 'Ошибка синхронизации')
                            ->body($res['message'])
                            ->{$res['ok'] ? 'success' : 'danger'}()
                            ->send();
                    }),

                Tables\Actions\EditAction::make()->label('Настроить'),
                Tables\Actions\DeleteAction::make(),
            ));
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListTelematicsAccounts::route('/'),
            'create' => Pages\CreateTelematicsAccount::route('/create'),
            'edit' => Pages\EditTelematicsAccount::route('/{record}/edit'),
        );
    }
}