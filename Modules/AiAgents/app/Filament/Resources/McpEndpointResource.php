<?php

namespace Modules\AiAgents\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\AiAgents\Filament\Resources\McpEndpointResource\Pages;
use Modules\AiAgents\Models\McpEndpoint;
use Modules\AiAgents\Services\McpToolRegistry;

class McpEndpointResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = McpEndpoint::class;
    protected static ?string $navigationIcon = 'heroicon-o-server-stack';
    protected static ?string $navigationGroup = 'MCP-сервер';
    protected static ?string $navigationLabel = 'Точки подключения MCP';
    protected static ?string $modelLabel = 'Точка подключения MCP';
    protected static ?string $pluralModelLabel = 'Точки подключения MCP';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Название')
                    ->placeholder('ИИ-диспетчер АвтоТрек')
                    ->required(),
                Forms\Components\Select::make('is_active')
                    ->label('Статус')
                    ->options([
                        1 => 'Активен',
                        0 => 'Отключён',
                    ])
                    ->default(1)
                    ->required(),
                Forms\Components\TextInput::make('slug')
                    ->label('Идентификатор пути (Slug)')
                    ->helperText('Подставляется в адрес: например, agent → /api/v1/Mcp/agent')
                    ->placeholder('agent')
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\Toggle::make('require_auth')
                    ->label('Требовать ключ API (Bearer-токен)')
                    ->default(true)
                    ->inline(false),
                Forms\Components\Textarea::make('description')
                    ->label('Внутреннее описание')
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('public_description')
                    ->label('Публичное описание для ИИ-агента')
                    ->helperText('Передаётся ИИ-клиенту при подключении для понимания возможностей сервера.')
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\CheckboxList::make('allowed_tools')
                    ->label('Разрешённые инструменты CRM (если не выбрано — доступны все)')
                    ->options(McpToolRegistry::availableToolOptions())
                    ->columns(2)
                    ->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('slug')->label('Идентификатор (Slug)')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('is_active')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (bool $state) => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (bool $state) => $state ? 'Активен' : 'Отключён'),
                Tables\Columns\TextColumn::make('full_url')
                    ->label('Адрес подключения (URL)')
                    ->copyable()
                    ->copyMessage('Адрес подключения скопирован'),
            ])
            ->actions([
                Tables\Actions\Action::make('test_tools')
                    ->label('Проверить инструменты')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->action(function (McpEndpoint $record) {
                        $tools = McpToolRegistry::definitions($record->allowed_tools);
                        $names = implode(', ', array_column($tools, 'name'));
                        Notification::make()->title('Доступно инструментов: ' . count($tools))->body($names)->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMcpEndpoints::route('/'),
            'create' => Pages\CreateMcpEndpoint::route('/create'),
            'edit' => Pages\EditMcpEndpoint::route('/{record}/edit'),
        ];
    }
}