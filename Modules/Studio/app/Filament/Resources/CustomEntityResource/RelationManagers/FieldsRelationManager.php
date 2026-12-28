<?php

namespace Modules\Studio\Filament\Resources\CustomEntityResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Studio\Models\CustomDictionary;

class FieldsRelationManager extends RelationManager
{
    protected static string $relationship = 'fields';
    protected static ?string $title = 'Поля карточки и списка';
    protected static ?string $modelLabel = 'Поле';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('label')->label('Название поля (в интерфейсе)')->required(),
            Forms\Components\TextInput::make('code')->label('Код поля (латиницей, без пробелов)')->required(),
            Forms\Components\Select::make('field_type')
                ->label('Тип поля')
                ->options([
                    'text' => 'Строка (текст)',
                    'textarea' => 'Многострочный текст',
                    'number' => 'Целое число',
                    'decimal' => 'Дробное число / Сумма',
                    'date' => 'Дата',
                    'datetime' => 'Дата и время',
                    'boolean' => 'Флажок (Да / Нет)',
                    'select' => 'Выпадающий список (справочник)',
                    'multiselect' => 'Множественный выбор',
                    'file' => 'Файл / Вложение',
                ])
                ->default('text')
                ->required()
                ->live(),
            Forms\Components\Select::make('dictionary_code')
                ->label('Справочник значений')
                ->options(fn () => CustomDictionary::pluck('name', 'code'))
                ->visible(fn (Forms\Get $get) => in_array($get('field_type'), ['select', 'multiselect']))
                ->searchable(),
            Forms\Components\TextInput::make('sort_order')->label('Порядок сортировки')->numeric()->default(10),
            Forms\Components\Toggle::make('is_required')->label('Обязательное поле'),
            Forms\Components\Toggle::make('show_in_detail')->label('Показывать в карточке')->default(true),
            Forms\Components\Toggle::make('show_in_list')->label('Показывать колонкой в таблице')->default(false),
            Forms\Components\Toggle::make('show_in_portal')->label('Показывать клиенту в портале')->default(false),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('label')->label('Название')->weight('bold'),
                Tables\Columns\TextColumn::make('code')->label('Код')->badge(),
                Tables\Columns\TextColumn::make('field_type')->label('Тип'),
                Tables\Columns\IconColumn::make('is_required')->label('Обяз.')->boolean(),
                Tables\Columns\IconColumn::make('show_in_list')->label('В списке')->boolean(),
                Tables\Columns\IconColumn::make('show_in_portal')->label('В портале')->boolean(),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->label('Добавить поле')])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}