<?php

namespace Modules\Studio\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Studio\Filament\Resources\CustomEntityRecordResource\Pages;
use Modules\Studio\Models\CustomEntity;
use Modules\Studio\Models\CustomEntityRecord;
use Modules\Studio\Services\StudioSchemaBuilder;

class CustomEntityRecordResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = CustomEntityRecord::class;
    protected static ?string $navigationIcon = 'heroicon-o-squares-plus';
    protected static ?string $navigationGroup = 'Справочники и клиенты';
    protected static ?string $navigationLabel = 'Пользовательские объекты';
    protected static ?string $modelLabel = 'Запись объекта';
    protected static ?string $pluralModelLabel = 'Пользовательские объекты';
    protected static ?int $navigationSort = 90;

    public static function shouldRegisterNavigation(): bool
    {
        return CustomEntity::where('is_system', false)->where('show_in_menu', true)->exists();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Основные данные')->schema([
                Forms\Components\Select::make('entity_code')
                    ->label('Тип объекта')
                    ->options(fn () => CustomEntity::where('is_system', false)->pluck('label_singular', 'code'))
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('name')
                    ->label('Название / Заголовок записи')
                    ->required()
                    ->maxLength(255),
            ])->columns(2),

            Forms\Components\Section::make('Поля объекта')
                ->visible(fn (Forms\Get $get) => filled($get('entity_code')) && count(StudioSchemaBuilder::getFormComponents($get('entity_code'))) > 0)
                ->schema(fn (Forms\Get $get) => filled($get('entity_code')) ? StudioSchemaBuilder::getFormComponents($get('entity_code')) : [])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('entity_code')
                    ->label('Объект')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => CustomEntity::where('code', $state)->value('label_singular') ?? $state),
                Tables\Columns\TextColumn::make('name')
                    ->label('Название')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создано')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('entity_code')
                    ->label('Тип объекта')
                    ->options(fn () => CustomEntity::where('is_system', false)->pluck('label_plural', 'code')),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomEntityRecords::route('/'),
            'create' => Pages\CreateCustomEntityRecord::route('/create'),
            'edit' => Pages\EditCustomEntityRecord::route('/{record}/edit'),
        ];
    }
}