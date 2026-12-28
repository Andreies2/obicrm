<?php

namespace Modules\AiAgents\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource\Pages;
use Modules\AiAgents\Models\AiKnowledgeEntry;

class AiKnowledgeEntryResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = AiKnowledgeEntry::class;
    protected static ?string $navigationIcon = 'heroicon-o-book-open';
    protected static ?string $navigationGroup = 'AI Agent RU';
    protected static ?string $navigationLabel = 'База знаний ИИ';
    protected static ?string $modelLabel = 'Запись базы знаний';
    protected static ?string $pluralModelLabel = 'База знаний ИИ';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('ai_agent_id')->label('Агент (пусто = для всех)')->relationship('agent', 'name')->searchable()->preload(),
            Forms\Components\TextInput::make('topic')->label('Тема / Категория')->placeholder('Замена СКЗИ / Калибровка / Глонассофт')->required(),
            Forms\Components\Textarea::make('question_pattern')->label('Типовой вопрос или описание проблемы')->required()->rows(3)->columnSpanFull(),
            Forms\Components\Textarea::make('answer_solution')->label('Эталонный ответ / решение')->required()->rows(4)->columnSpanFull(),
            Forms\Components\Toggle::make('is_approved')->label('Подтверждено для использования в ответах')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('topic')->label('Тема')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('question_pattern')->label('Вопрос / Ситуация')->limit(55)->searchable(),
                Tables\Columns\TextColumn::make('source')->label('Источник')->badge(),
                Tables\Columns\IconColumn::make('is_approved')->label('Активна')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAiKnowledgeEntries::route('/'),
            'create' => Pages\CreateAiKnowledgeEntry::route('/create'),
            'edit' => Pages\EditAiKnowledgeEntry::route('/{record}/edit'),
        ];
    }
}