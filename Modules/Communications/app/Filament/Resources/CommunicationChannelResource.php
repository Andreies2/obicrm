<?php

namespace Modules\Communications\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Communications\Filament\Resources\CommunicationChannelResource\Pages;
use Modules\Communications\Models\CommunicationChannel;

class CommunicationChannelResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = CommunicationChannel::class;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-oval-left-ellipsis';
    protected static ?string $navigationGroup = 'Коммуникации';
    protected static ?string $navigationLabel = 'Каналы связи и боты';
    protected static ?string $modelLabel = 'Канал связи';
    protected static ?string $pluralModelLabel = 'Каналы связи и боты';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные параметры канала')->schema([
                Forms\Components\TextInput::make('name')->label('Название канала')->placeholder('Бот диспетчерской Telegram')->required(),
                Forms\Components\Select::make('driver')->label('Тип канала')->options([
                    'telegram' => 'Telegram Bot',
                    'max' => 'MAX (Мессенджер)',
                    'vk' => 'ВКонтакте (Callback API)',
                    'email' => 'Электронная почта (IMAP / SMTP)',
                ])->default('telegram')->live()->required(),
                Forms\Components\Toggle::make('auto_create_order')->label('Автоматически создавать Заявку из входящих')->default(true),
                Forms\Components\Toggle::make('ai_auto_reply')->label('Автоответ ИИ-агента (GigaChat / YandexGPT)')->default(false),
                Forms\Components\Toggle::make('is_active')->label('Канал активен')->default(true),
            ])->columns(2),

            Forms\Components\Section::make('Ключи и настройки бота')
                ->visible(fn (Forms\Get $get) => in_array($get('driver'), ['telegram', 'max', 'vk'], true))
                ->schema([
                    Forms\Components\TextInput::make('bot_token')->label('Токен бота / Ключ доступа API')->password()->revealable(),
                    Forms\Components\TextInput::make('secret_token')->label('Секретный ключ / Код подтверждения ВК'),
                ])->columns(2),

            Forms\Components\Section::make('Настройки почты (IMAP / SMTP)')
                ->visible(fn (Forms\Get $get) => $get('driver') === 'email')
                ->schema([
                    Forms\Components\TextInput::make('imap_host')->label('IMAP-сервер'),
                    Forms\Components\TextInput::make('smtp_host')->label('SMTP-сервер'),
                    Forms\Components\TextInput::make('smtp_port')->label('Порт SMTP')->numeric()->default(465),
                    Forms\Components\TextInput::make('email_login')->label('Email / Логин'),
                    Forms\Components\TextInput::make('email_password')->label('Пароль приложения')->password()->revealable(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('driver')->label('Платформа')->badge(),
                Tables\Columns\TextColumn::make('webhook_url')->label('URL вебхука')->copyable(),
                Tables\Columns\IconColumn::make('auto_create_order')->label('Автозаявка')->boolean(),
                Tables\Columns\IconColumn::make('ai_auto_reply')->label('ИИ-ответ')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCommunicationChannels::route('/'),
            'create' => Pages\CreateCommunicationChannel::route('/create'),
            'edit' => Pages\EditCommunicationChannel::route('/{record}/edit'),
        ];
    }
}