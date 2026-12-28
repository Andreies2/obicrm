<?php

namespace Modules\Studio\Filament\Resources\CustomEntityResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Studio\Models\CustomDictionary;

class FieldsRelationManager extends RelationManager
{
    protected static string $relationship = 'fields';
    protected static ?string $title = 'Поля и макеты объекта (Field & Layout Manager)';
    protected static ?string $modelLabel = 'поле';
    protected static ?string $pluralModelLabel = 'Поля';

    public function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Основные параметры поля (EspoCRM Field Type)')->schema(array(
                Forms\Components\TextInput::make('label')
                    ->label('Метка (название поля)')
                    ->placeholder('Например: Серийный номер СКЗИ, Срок поверки')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get, $record): void {
                        if (! $record && filled($state) && blank($get('code'))) {
                            $set('code', Str::slug($state, '_'));
                        }
                    })
                    ->required(),

                Forms\Components\TextInput::make('code')
                    ->label('Название (системный код)')
                    ->placeholder('serial_skzi')
                    ->required(),

                Forms\Components\Select::make('field_type')
                    ->label('Тип поля')
                    ->hintIcon('heroicon-m-information-circle', tooltip: 'Все 22 типа полей из стандарта EspoCRM: Автоинкрементный, Адрес, Валюта, Внешний, Дата, Дата-время, Десятичная дробь, Изображение, Контрольный список, Логический тип, Массив, Множественный список, Несколько вложений, Номер, Редактор, Список, Строка, Текст, Файл, Целое число, Штрих-код, Url-адрес.')
                    ->searchable()
                    ->options(array(
                        'varchar' => 'Строка (Varchar)',
                        'text' => 'Текст (Text)',
                        'wysiwyg' => 'Редактор (WYSIWYG)',
                        'int' => 'Целое число (Int)',
                        'float' => 'Десятичная дробь (Float)',
                        'currency' => 'Валюта ₽ (Currency)',
                        'autoincrement' => 'Автоинкрементный (Auto-increment)',
                        'number' => 'Номер с префиксом (Number)',
                        'date' => 'Дата (Date)',
                        'datetime' => 'Дата-время (DateTime)',
                        'bool' => 'Логический тип Да/Нет (Bool)',
                        'enum' => 'Список из справочника (Enum)',
                        'multiEnum' => 'Множественный список (Multi-Enum)',
                        'array' => 'Массив значений (Array)',
                        'checklist' => 'Контрольный список (Checklist)',
                        'address' => 'Адрес (Address)',
                        'url' => 'Url-адрес ресурса (Url)',
                        'urlMultiple' => 'Url Multiple (Несколько ссылок)',
                        'barcode' => 'Штрих-код / QR (Barcode)',
                        'image' => 'Изображение (Image)',
                        'file' => 'Файл (File)',
                        'attachmentMultiple' => 'Несколько вложений (Attachment Multiple)',
                        'link' => 'Связь с объектом (Link)',
                        'foreign' => 'Внешний — поле связанного объекта (Foreign)',
                    ))
                    ->default('varchar')
                    ->live()
                    ->required(),

                Forms\Components\Select::make('dictionary_code')
                    ->label('Справочник (Список значений)')
                    ->options(fn () => CustomDictionary::pluck('name', 'code')->toArray())
                    ->visible(fn (Forms\Get $get) => in_array($get('field_type'), array('enum', 'multiEnum', 'select', 'multiselect'), true))
                    ->searchable(),

                Forms\Components\TextInput::make('number_prefix')
                    ->label('Префикс номера')
                    ->placeholder('Например: З- или №')
                    ->visible(fn (Forms\Get $get) => $get('field_type') === 'number'),

                Forms\Components\Select::make('target_entity')
                    ->label('Связанный объект')
                    ->options(array(
                        'company' => 'Контрагент',
                        'vehicle' => 'Транспортное средство (ТС)',
                        'order' => 'Заявка / Наряд',
                        'user' => 'Сотрудник / Пользователь',
                    ))
                    ->visible(fn (Forms\Get $get) => in_array($get('field_type'), array('link', 'foreign'), true)),

                Forms\Components\TextInput::make('foreign_field')
                    ->label('Поле из связанного объекта')
                    ->placeholder('Например: inn или phone')
                    ->visible(fn (Forms\Get $get) => $get('field_type') === 'foreign'),
            ))->columns(2),

            Forms\Components\Section::make('Макеты отображения (Layout Manager: Список, Детализация, Канбан, Фильтры)')->schema(array(
                Forms\Components\TextInput::make('section_name')
                    ->label('Панель / Секция в Детализации')
                    ->default('Основная информация')
                    ->required(),
                Forms\Components\Select::make('column_span')
                    ->label('Ширина в Детализации')
                    ->options(array(
                        1 => '1 колонка (50%)',
                        2 => '2 колонки (100%)',
                    ))
                    ->default(1),
                Forms\Components\TextInput::make('placeholder')->label('Подсказка внутри поля'),
                Forms\Components\TextInput::make('tooltip')->label('Всплывающая подсказка (i)'),
                Forms\Components\TextInput::make('default_value')->label('Значение по умолчанию'),
                Forms\Components\TextInput::make('sort_order')->label('Порядок в макете')->numeric()->default(10),

                Forms\Components\Checkbox::make('is_required')->label('Обязательное'),
                Forms\Components\Checkbox::make('is_readonly')->label('Только чтение'),
                Forms\Components\Checkbox::make('show_in_detail')->label('Макет: Детализация')->default(true),
                Forms\Components\Checkbox::make('show_in_list')->label('Макет: Список')->default(true),
                Forms\Components\Checkbox::make('show_in_filter')->label('Макет: Фильтры поиска')->default(false),
                Forms\Components\Checkbox::make('show_in_kanban')->label('Макет: Карточка Канбан')->default(false),
                Forms\Components\Checkbox::make('show_in_mass_update')->label('Макет: Массовое обновление')->default(false),
                Forms\Components\Checkbox::make('show_in_portal')->label('Макет: Клиентский портал')->default(false),
            ))->columns(4),
        ));
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\TextColumn::make('sort_order')->label('№')->sortable(),
                Tables\Columns\TextColumn::make('label')->label('Метка')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('code')->label('Название')->color('gray'),
                Tables\Columns\TextColumn::make('field_type')->label('Тип')->badge(),
                Tables\Columns\TextColumn::make('section_name')->label('Панель'),
                Tables\Columns\IconColumn::make('is_required')->label('Обяз.')->boolean(),
                Tables\Columns\IconColumn::make('show_in_list')->label('Список')->boolean(),
                Tables\Columns\IconColumn::make('show_in_filter')->label('Фильтр')->boolean(),
                Tables\Columns\IconColumn::make('show_in_kanban')->label('Канбан')->boolean(),
            ))
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->headerActions(array(
                Tables\Actions\CreateAction::make()->label('Добавить поле'),
            ))
            ->actions(array(
                Tables\Actions\EditAction::make()->label('Редактировать'),
                Tables\Actions\DeleteAction::make(),
            ));
    }
}