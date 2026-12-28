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
    protected static ?string $title = 'Поля сущности и макет карточки (Field & Layout Manager)';
    protected static ?string $modelLabel = 'Поле';
    protected static ?string $pluralModelLabel = 'Поля';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Название и тип поля')->schema([
                Forms\Components\TextInput::make('label')
                    ->label('Отображаемое название поля (на русском)')
                    ->placeholder('Например: Госномер прицепа, Срок поверки, Ответственный')
                    ->required(),
                Forms\Components\TextInput::make('code')
                    ->label('Системный код (латиницей)')
                    ->placeholder('trailer_plate')
                    ->required(),
                Forms\Components\Select::make('field_type')
                    ->label('Тип поля')
                    ->options([
                        'text' => 'Строка (Varchar)',
                        'textarea' => 'Многострочный текст (Text)',
                        'number' => 'Целое число (Int)',
                        'decimal' => 'Дробное число (Float)',
                        'currency' => 'Валюта / Сумма ₽ (Currency)',
                        'date' => 'Дата (Date)',
                        'datetime' => 'Дата и время (DateTime)',
                        'boolean' => 'Флажок Да/Нет (Bool)',
                        'select' => 'Выпадающий список из справочника (Enum)',
                        'multiselect' => 'Множественный выбор (Multi-Enum)',
                        'link' => 'Связь с другой сущностью (Link)',
                        'file' => 'Файл / Вложение (File)',
                    ])
                    ->default('text')
                    ->live()
                    ->required(),
                Forms\Components\Select::make('dictionary_code')
                    ->label('Справочник значений')
                    ->options(fn () => CustomDictionary::pluck('name', 'code')->toArray())
                    ->visible(fn (Forms\Get $get) => in_array($get('field_type'), ['select', 'multiselect'], true))
                    ->searchable(),
                Forms\Components\Select::make('target_entity')
                    ->label('Связанная сущность')
                    ->options([
                        'company' => 'Контрагент',
                        'vehicle' => 'Транспортное средство (ТС)',
                        'order' => 'Заявка / Наряд',
                        'user' => 'Сотрудник / Пользователь',
                    ])
                    ->visible(fn (Forms\Get $get) => $get('field_type') === 'link'),
            ])->columns(2),

            Forms\Components\Section::make('Раскладка и поведение (Layout & Rules)')->schema([
                Forms\Components\TextInput::make('section_name')
                    ->label('Секция / Панель в карточке')
                    ->default('Дополнительные поля')
                    ->required(),
                Forms\Components\Select::make('column_span')
                    ->label('Ширина поля в карточке')
                    ->options([
                        1 => '1 колонка (половина ширины)',
                        2 => '2 колонки (во всю ширину)',
                    ])
                    ->default(1),
                Forms\Components\TextInput::make('placeholder')->label('Подсказка внутри поля (Placeholder)'),
                Forms\Components\TextInput::make('tooltip')->label('Пояснение под полем (Tooltip)'),
                Forms\Components\TextInput::make('default_value')->label('Значение по умолчанию'),
                Forms\Components\TextInput::make('sort_order')->label('Порядок сортировки')->numeric()->default(10),
                Forms\Components\Toggle::make('is_required')->label('Обязательное поле')->default(false),
                Forms\Components\Toggle::make('is_readonly')->label('Только для чтения')->default(false),
                Forms\Components\Toggle::make('show_in_list')->label('Показывать в таблице списка')->default(true),
                Forms\Components\Toggle::make('show_in_detail')->label('Показывать в карточке')->default(true),
                Forms\Components\Toggle::make('show_in_portal')->label('Показывать в клиентском портале')->default(false),
            ])->columns(3),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('№')->sortable(),
                Tables\Columns\TextColumn::make('label')->label('Название поля')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('code')->label('Код')->color('gray'),
                Tables\Columns\TextColumn::make('field_type')->label('Тип')->badge(),
                Tables\Columns\TextColumn::make('section_name')->label('Секция карточки'),
                Tables\Columns\IconColumn::make('is_required')->label('Обяз.')->boolean(),
                Tables\Columns\IconColumn::make('show_in_list')->label('В списке')->boolean(),
                Tables\Columns\IconColumn::make('show_in_portal')->label('В портале')->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Добавить поле'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Изменить название / настройки'),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}