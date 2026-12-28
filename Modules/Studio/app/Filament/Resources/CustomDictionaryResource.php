<?php

namespace Modules\Studio\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Studio\Filament\Resources\CustomDictionaryResource\Pages;
use Modules\Studio\Models\CustomDictionary;

class CustomDictionaryResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = CustomDictionary::class;
    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $navigationLabel = 'Справочники списков';
    protected static ?string $modelLabel = 'Справочник';
    protected static ?string $pluralModelLabel = 'Справочники списков';
    protected static ?int $navigationSort = 30;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Название справочника')->placeholder('Модели тахографов')->required(),
            Forms\Components\TextInput::make('code')->label('Системный код (латиницей)')->placeholder('tachograph_models')->required()->unique(ignoreRecord: true),
            Forms\Components\Repeater::make('items')
                ->label('Значения списка')
                ->schema([
                    Forms\Components\TextInput::make('key')->label('Ключ (латиницей)')->required(),
                    Forms\Components\TextInput::make('label')->label('Отображаемое название')->required(),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->defaultItems(2),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Название')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('code')->label('Код')->badge(),
                Tables\Columns\TextColumn::make('items')->label('Элементов')->formatStateUsing(fn ($state) => is_array($state) ? count($state) : 0),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomDictionaries::route('/'),
            'create' => Pages\CreateCustomDictionary::route('/create'),
            'edit' => Pages\EditCustomDictionary::route('/{record}/edit'),
        ];
    }
}