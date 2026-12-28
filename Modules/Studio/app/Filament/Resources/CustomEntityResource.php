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
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Конструктор объектов и полей';
    protected static ?string $modelLabel = 'Объект (сущность)';
    protected static ?string $pluralModelLabel = 'Объекты и поля';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->label('Системный код (латиницей)')
                ->placeholder('например: company или custom_sim_cards')
                ->required()
                ->disabled(fn (?CustomEntity $record) => $record?->is_system ?? false)
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('label_singular')
                ->label('Название (ед. число)')
                ->placeholder('SIM-карта')
                ->required(),
            Forms\Components\TextInput::make('label_plural')
                ->label('Название в меню (мн. число)')
                ->placeholder('SIM-карты')
                ->required(),
            Forms\Components\TextInput::make('icon')
                ->label('Иконка Heroicon')
                ->default('heroicon-o-rectangle-stack'),
            Forms\Components\Toggle::make('show_in_menu')->label('Показывать в меню админки')->default(true),
            Forms\Components\Toggle::make('show_in_portal')->label('Доступно в портале клиента')->default(false),
            Forms\Components\Toggle::make('api_enabled')->label('Включить REST API')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('label_plural')->label('Объект')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('code')->label('Код')->badge()->color('gray'),
                Tables\Columns\IconColumn::make('is_system')->label('Системный')->boolean(),
                Tables\Columns\TextColumn::make('fields_count')->counts('fields')->label('Доп. полей'),
                Tables\Columns\IconColumn::make('show_in_portal')->label('Портал')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [FieldsRelationManager::class];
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