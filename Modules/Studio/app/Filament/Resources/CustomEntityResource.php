<?php

namespace Modules\Studio\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Studio\Filament\Resources\CustomEntityResource\Pages;
use Modules\Studio\Filament\Resources\CustomEntityResource\RelationManagers\FieldsRelationManager;
use Modules\Studio\Models\CustomEntity;

class CustomEntityResource extends Resource
{
    protected static ?string $model = CustomEntity::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Объекты и сущности (Studio)';
    protected static ?string $modelLabel = 'Сущность';
    protected static ?string $pluralModelLabel = 'Сущности и поля';
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные параметры сущности')->schema([
                Forms\Components\TextInput::make('label_singular')->label('Название в ед. числе')->placeholder('Например: Прицеп / Договор ТО')->required(),
                Forms\Components\TextInput::make('label_plural')->label('Название во мн. числе')->placeholder('Например: Прицепы / Договоры ТО')->required(),
                Forms\Components\TextInput::make('code')->label('Системный код (латиницей)')->placeholder('trailer')->disabled(fn (?CustomEntity $record) => $record?->is_system ?? false)->required()->unique(ignoreRecord: true),
                Forms\Components\Select::make('entity_type')->label('Тип сущности (как в EspoCRM)')->options([
                    'Base' => 'Базовый (Base)',
                    'BasePlus' => 'Расширенный с историей и лентой (BasePlus)',
                    'Event' => 'Событие / Календарь (Event)',
                ])->default('BasePlus')->required(),
                Forms\Components\Toggle::make('show_in_menu')->label('Показывать в боковом меню')->default(true),
                Forms\Components\Toggle::make('show_in_portal')->label('Доступно в клиентском портале')->default(false),
                Forms\Components\Toggle::make('has_stream')->label('Включить ленту изменений (Stream)')->default(true),
                Forms\Components\Toggle::make('api_enabled')->label('Доступно через REST API и MCP')->default(true),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('label_plural')->label('Сущность (Мн. число)')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('label_singular')->label('Ед. число')->searchable(),
                Tables\Columns\TextColumn::make('code')->label('Код')->color('gray'),
                Tables\Columns\TextColumn::make('entity_type')->label('Тип')->badge(),
                Tables\Columns\TextColumn::make('fields_count')->counts('fields')->label('Доп. полей'),
                Tables\Columns\IconColumn::make('is_system')->label('Системная')->boolean(),
                Tables\Columns\IconColumn::make('show_in_menu')->label('В меню')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make()->label('Поля и настройки'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            FieldsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomEntities::route('/'),
            'create' => Pages\CreateCustomEntity::route('/create'),
            'edit' => Pages\EditCustomEntity::route('/{record}/edit'),
        ];
    }
}