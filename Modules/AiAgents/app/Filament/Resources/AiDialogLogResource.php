<?php

namespace Modules\AiAgents\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\AiAgents\Filament\Resources\AiDialogLogResource\Pages;
use Modules\AiAgents\Models\AiDialogLog;

class AiDialogLogResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = AiDialogLog::class;
    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'AI Agent RU';
    protected static ?string $navigationLabel = 'Журнал диалогов AI';
    protected static ?string $modelLabel = 'Запись диалога';
    protected static ?string $pluralModelLabel = 'Журнал диалогов AI';
    protected static ?int $navigationSort = 30;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Дата')->dateTime('d.m.Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('agent.name')->label('Агент'),
                Tables\Columns\TextColumn::make('channel')->label('Канал')->badge(),
                Tables\Columns\TextColumn::make('user_message')->label('Запрос')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('tokens_used')->label('Токенов')->numeric(),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $s) => $s === 'success' ? 'success' : 'danger'),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiDialogLogs::route('/'),
        ];
    }
}