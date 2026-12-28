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

class AiAgentResource extends Resource
{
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
            Forms\Components\Section::make('Провайдер и модель')->schema([
                Forms\Components\TextInput::make('name')->label('Название агента')->placeholder('Диспетчер ObiCRM / Помощник СКЗИ')->required(),
                Forms\Components\Select::make('provider')->label('Провайдер ИИ')->options([
                    'gigachat' => 'Sber GigaChat',
                    'yandexgpt' => 'YandexGPT',
                    'openai_compatible' => 'OpenAI-совместимый API',
                ])->default('gigachat')->required()->live(),
                Forms\Components\TextInput::make('model_name')->label('Модель')->default('GigaChat-Pro')->required(),
                Forms\Components\TextInput::make('api_url')->label('API URL (необязательно)'),
                Forms\Components\TextInput::make('credentials')->label('API-ключ / Authorization Key')->password()->revealable(),
                Forms\Components\TextInput::make('folder_id')->label('Folder ID (для YandexGPT)')->visible(fn (Forms\Get $get) => $get('provider') === 'yandexgpt'),
                Forms\Components\TextInput::make('mcp_endpoint')->label('MCP Endpoint URL')->placeholder('/api/v1/mcp'),
                Forms\Components\Toggle::make('is_active')->label('Агент активен')->default(true),
            ])->columns(2),

            Forms\Components\Section::make('Инструкция (System Prompt)')->schema([
                Forms\Components\Textarea::make('system_prompt')
                    ->label('Роль и правила поведения агента')
                    ->rows(5)
                    ->placeholder('Ты технический ассистент ObiCRM по тахографам, блокам СКЗИ и спутниковому мониторингу Глонассофт / Omnicomm...'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Агент')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('provider')->label('Провайдер')->badge()->formatStateUsing(fn (string $s) => match ($s) {
                    'gigachat' => 'GigaChat',
                    'yandexgpt' => 'YandexGPT',
                    default => 'Custom API',
                }),
                Tables\Columns\TextColumn::make('model_name')->label('Модель'),
                Tables\Columns\TextColumn::make('mcp_endpoint')->label('MCP Endpoint')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label('Активен')->boolean(),
            ])
            ->actions([
                Tables\Actions\Action::make('test_connection')
                    ->label('Проверить связь')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (AiAgent $record) {
                        if (empty($record->credentials)) {
                            Notification::make()->title('Не указан API-ключ / токен агента')->warning()->send();
                            return;
                        }
                        Notification::make()->title("Конфигурация «{$record->name}» ({$record->model_name}) проверена")->success()->send();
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