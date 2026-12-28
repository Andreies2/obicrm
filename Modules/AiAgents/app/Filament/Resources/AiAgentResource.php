<?php

namespace Modules\AiAgents\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\AiAgents\Filament\Resources\AiAgentResource\Pages;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Models\McpEndpoint;
use Modules\AiAgents\Services\AiAgentEngineService;

class AiAgentResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = AiAgent::class;
    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationGroup = 'AI Agent RU';
    protected static ?string $navigationLabel = 'AI-агенты';
    protected static ?string $modelLabel = 'AI-агент';
    protected static ?string $pluralModelLabel = 'AI-агенты';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные параметры агента')->schema([
                Forms\Components\TextInput::make('name')->label('Название')->placeholder('AiAvtotrek')->required(),
                Forms\Components\TextInput::make('code')->label('Код')->placeholder('ai_avtotrek'),
                Forms\Components\Select::make('provider')->label('Провайдер')->options([
                    'gigachat' => 'GigaChat (Сбер)',
                    'yandexgpt' => 'YandexGPT',
                ])->default('gigachat')->required(),
                Forms\Components\TextInput::make('model_name')->label('Модель')->default('GigaChat-2-Pro')->required(),
                Forms\Components\TextInput::make('temperature')->label('Температура')->numeric()->step(0.1)->minValue(0)->maxValue(2)->default(0.2),
                Forms\Components\Toggle::make('is_active')->label('Активен')->default(true)->inline(false),
            ])->columns(2),

            Forms\Components\Section::make('ObiCRM MCP и доступ')->schema([
                Forms\Components\TextInput::make('mcp_endpoint')
                    ->label('MCP Endpoint URL')
                    ->default(fn () => McpEndpoint::first()?->full_url ?? url('/api/v1/Mcp/agent')),
                Forms\Components\TextInput::make('mcp_api_token')
                    ->label('API-ключ пользователя (Bearer Token)')
                    ->password()
                    ->revealable(),
            ])->columns(2),

            Forms\Components\Section::make('GigaChat API')->schema([
                Forms\Components\TextInput::make('api_url')->label('Базовый URL GigaChat API')->default('https://giga.chat'),
                Forms\Components\TextInput::make('gigachat_client_id')->label('GigaChat Client ID'),
                Forms\Components\Select::make('gigachat_scope')->label('GigaChat Scope')->options([
                    'GIGACHAT_API_PERS' => 'GIGACHAT_API_PERS (Физлица)',
                    'GIGACHAT_API_B2B' => 'GIGACHAT_API_B2B (ИП и юрлица по пакетам)',
                    'GIGACHAT_API_CORP' => 'GIGACHAT_API_CORP (Корпоративный)',
                ])->default('GIGACHAT_API_PERS'),
                Forms\Components\TextInput::make('credentials')->label('Ключ авторизации (Authorization key)')->password()->revealable(),
                Forms\Components\Toggle::make('verify_ssl')->label('Проверять SSL сертификат')->default(false)->inline(false),
                Forms\Components\TextInput::make('ca_cert_path')->label('Путь к сертификату Минцифры (PEM / bundle)')->default('data/certs/russian_trusted_root_ca.pem'),
            ])->columns(2),

            Forms\Components\Section::make('YandexGPT API')->schema([
                Forms\Components\TextInput::make('folder_id')->label('Yandex Cloud Folder ID (каталог)'),
                Forms\Components\TextInput::make('yandex_api_key')->label('Yandex Cloud API-ключ')->password()->revealable(),
            ])->columns(2),

            Forms\Components\Section::make('Резерв и автопереключение')->schema([
                Forms\Components\Toggle::make('fallback_enabled')->label('Автопереключение при исчерпании токенов/квоты')->default(false)->inline(false),
                Forms\Components\Select::make('fallback_provider')->label('Резервный провайдер')->options([
                    'yandexgpt' => 'YandexGPT',
                    'gigachat' => 'GigaChat (Сбер)',
                ])->default('yandexgpt'),
                Forms\Components\TextInput::make('fallback_model')->label('Резервная модель (или кастомный ID)')->default('yandexgpt-lite'),
            ])->columns(2),

            Forms\Components\Section::make('Промпт и описание')->schema([
                Forms\Components\Textarea::make('system_prompt')->label('Системный промпт')->rows(4)->columnSpanFull(),
                Forms\Components\Textarea::make('description')->label('Описание')->rows(2)->columnSpanFull(),
            ]),
        ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('provider')->label('Провайдер')->formatStateUsing(fn (?string $state) => $state === 'yandexgpt' ? 'YandexGPT' : 'GigaChat (Сбер)'),
                Tables\Columns\TextColumn::make('model_name')->label('Модель'),
                Tables\Columns\TextColumn::make('connection_status')
                    ->label('Статус связи')
                    ->badge()
                    ->color(fn (?string $state) => match ($state) {
                        'connected' => 'success',
                        'error' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'connected' => 'Подключено',
                        'error' => 'Ошибка',
                        default => 'Не проверялось',
                    }),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('test_connection')
                    ->label('Проверить связь')
                    ->icon('heroicon-o-signal')
                    ->color('primary')
                    ->action(function (AiAgent $record) {
                        $res = AiAgentEngineService::testConnection($record);
                        if ($res['ok']) {
                            Notification::make()->title($res['message'])->success()->send();
                        } else {
                            Notification::make()->title('Ошибка подключения')->body($res['message'])->danger()->send();
                        }
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiAgents::route('/'),
            'create' => Pages\CreateAiAgent::route('/create'),
            'edit' => Pages\EditAiAgent::route('/{record}/edit'),
        ];
    }
}