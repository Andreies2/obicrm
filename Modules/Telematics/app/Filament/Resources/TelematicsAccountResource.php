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
use Modules\Telematics\Services\TelematicsSyncService;
use Throwable;

class TelematicsAccountResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = TelematicsAccount::class;
    protected static ?string $navigationIcon = 'heroicon-o-rss';
    protected static ?string $navigationGroup = 'Автопарк и телематика';
    protected static ?string $navigationLabel = 'Серверы телематики';
    protected static ?string $modelLabel = 'Подключение телематики';
    protected static ?string $pluralModelLabel = 'Серверы телематики';
    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Название подключения')->placeholder('Глонассофт основной / Omnicomm Online')->required(),
            Forms\Components\Select::make('provider')->label('Провайдер')->options([
                'glonassoft' => 'Глонассофт',
                'omnicomm' => 'Omnicomm Online',
            ])->required(),
            Forms\Components\TextInput::make('api_url')->label('URL API сервера')->placeholder('https://glonasssoft.ru')->required(),
            Forms\Components\TextInput::make('login')->label('Логин (если требуется)'),
            Forms\Components\TextInput::make('password_or_token')->label('Пароль или API-токен')->password()->revealable()->required(),
            Forms\Components\Toggle::make('is_active')->label('Активно (участвует в автосинхронизации)')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Подключение')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('provider')->label('Провайдер')->badge()->formatStateUsing(fn (string $s) => $s === 'omnicomm' ? 'Omnicomm Online' : 'Глонассофт'),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
                Tables\Columns\TextColumn::make('last_synced_at')->label('Последний опрос')->dateTime('d.m.Y H:i')->placeholder('Ещё не запускался'),
                Tables\Columns\TextColumn::make('last_error')->label('Ошибка')->limit(40)->color('danger')->placeholder('Ок'),
            ])
            ->actions([
                Tables\Actions\Action::make('sync_now')
                    ->label('Синхронизировать')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->action(function (TelematicsAccount $record) {
                        try {
                            $count = TelematicsSyncService::syncAccount($record);
                            Notification::make()->title("Синхронизация завершена. Обновлено ТС: {$count}")->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Ошибка синхронизации')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTelematicsAccounts::route('/'),
            'create' => Pages\CreateTelematicsAccount::route('/create'),
            'edit' => Pages\EditTelematicsAccount::route('/{record}/edit'),
        ];
    }
}