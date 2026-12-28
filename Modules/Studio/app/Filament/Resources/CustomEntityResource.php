<?php

namespace Modules\Studio\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Studio\Filament\Resources\CustomEntityResource\Pages;
use Modules\Studio\Filament\Resources\CustomEntityResource\RelationManagers\FieldsRelationManager;
use Modules\Studio\Models\CustomEntity;
use Modules\Studio\Models\CustomField;

class CustomEntityResource extends Resource
{
    protected static ?string $model = CustomEntity::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube-transparent';
    protected static ?string $navigationGroup = 'Администрирование';
    protected static bool $shouldRegisterNavigation = false;
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $navigationLabel = 'Управление объектами';
    protected static ?string $modelLabel = 'объект';
    protected static ?string $pluralModelLabel = 'Управление объектами';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema(array(
            Forms\Components\Section::make('Параметры объекта (Entity Manager)')->schema(array(
                Forms\Components\TextInput::make('code')
                    ->label('Название')
                    ->placeholder('Например: CArhivZaiavok, Trailer')
                    ->disabled(fn (?CustomEntity $record) => $record?->is_system ?? false)
                    ->required()
                    ->unique(ignoreRecord: true),

                Forms\Components\Select::make('entity_type')
                    ->label('Тип')
                    ->hintIcon('heroicon-m-information-circle', tooltip: 'База, Base Plus, Событие, Личность, Компания — определяет базовый набор полей и поведение объекта.')
                    ->options(array(
                        'Base' => 'База',
                        'BasePlus' => 'Base Plus',
                        'Event' => 'Событие',
                        'Person' => 'Личность',
                        'Company' => 'Компания',
                    ))
                    ->default('BasePlus')
                    ->selectablePlaceholder(false)
                    ->required(),

                Forms\Components\TextInput::make('label_singular')
                    ->label('Метка (единственное число)')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get, ?CustomEntity $record): void {
                        if (! $record && filled($state) && blank($get('code'))) {
                            $set('code', Str::studly(Str::slug($state, '_')));
                        }
                    })
                    ->required(),

                Forms\Components\TextInput::make('label_plural')
                    ->label('Метка (множественное число)')
                    ->required(),

                Forms\Components\Select::make('icon')
                    ->label('Значок')
                    ->placeholder('Нет')
                    ->searchable()
                    ->options(array(
                        'heroicon-o-rectangle-stack' => 'Карточки (по умолчанию)',
                        'heroicon-o-truck' => 'Грузовик / Транспорт',
                        'heroicon-o-document-text' => 'Документ / Архив заявок',
                        'heroicon-o-user' => 'Пользователь / Личность',
                        'heroicon-o-building-office-2' => 'Здание / Компания',
                        'heroicon-o-calendar-days' => 'Календарь / Событие',
                        'heroicon-o-wrench-screwdriver' => 'Инструмент / Сервис',
                        'heroicon-o-cpu-chip' => 'Оборудование / СКЗИ',
                        'heroicon-o-folder' => 'Папка / Архив',
                        'heroicon-o-key' => 'Ключ / Доступ',
                        'heroicon-o-phone' => 'Телефон / Звонок',
                        'heroicon-o-banknotes' => 'Финансы / Счёт',
                        'heroicon-o-map-pin' => 'Геометка / Объект',
                    )),

                Forms\Components\ColorPicker::make('color')
                    ->label('Цвет'),

                Forms\Components\Checkbox::make('is_disabled')
                    ->label('Отключено')
                    ->default(false),

                Forms\Components\Checkbox::make('has_stream')
                    ->label('Лента')
                    ->default(true),

                Forms\Components\Select::make('default_order_field')
                    ->label('Default Order Field (Сортировка по умолчанию)')
                    ->options(function (?CustomEntity $record): array {
                        $base = array('id' => 'ID - уникальный идентификатор', 'created_at' => 'Создано в', 'updated_at' => 'Изменено в');
                        if (! $record) {
                            return $base;
                        }
                        $fields = CustomField::where('entity_code', $record->code)->pluck('label', 'code')->toArray();
                        return array_merge($base, $fields);
                    })
                    ->default('id'),

                Forms\Components\Select::make('default_order_direction')
                    ->label('Default Order Direction')
                    ->options(array(
                        'desc' => 'По убыванию',
                        'asc' => 'По возрастанию',
                    ))
                    ->default('desc'),

                Forms\Components\Select::make('text_filter_fields')
                    ->label('Поля текстовых фильтров')
                    ->multiple()
                    ->searchable()
                    ->options(function (?CustomEntity $record): array {
                        $base = array('id' => 'ID', 'number' => 'Номер', 'name' => 'Название', 'plate_number' => 'Госномер', 'inn' => 'ИНН');
                        if (! $record) {
                            return $base;
                        }
                        $fields = CustomField::where('entity_code', $record->code)->pluck('label', 'code')->toArray();
                        return array_merge($base, $fields);
                    }),

                Forms\Components\Select::make('status_field')
                    ->label('Поле статуса')
                    ->searchable()
                    ->options(function (?CustomEntity $record): array {
                        $base = array('status' => 'Статус (системный)');
                        if (! $record) {
                            return $base;
                        }
                        $fields = CustomField::where('entity_code', $record->code)->pluck('label', 'code')->toArray();
                        return array_merge($base, $fields);
                    }),

                Forms\Components\Checkbox::make('show_in_menu')
                    ->label('Показывать в боковом меню')
                    ->default(true),

                Forms\Components\Checkbox::make('show_in_portal')
                    ->label('Доступно в клиентском портале')
                    ->default(false),
            ))->columns(2),

            Forms\Components\Section::make('Макет карточки (Перетягивание полей мышкой)')
                ->visible(fn (?CustomEntity $record) => $record !== null)
                ->schema(array(
                    Forms\Components\View::make('studio::filament.components.layout-wrapper')
                        ->columnSpanFull(),
                )),

            Forms\Components\Section::make('Формула (Перед сохранением пользовательского сценария)')
                ->collapsed(fn (?CustomEntity $record) => blank($record?->before_save_formula))
                ->schema(array(
                    Forms\Components\Textarea::make('before_save_formula')
                        ->label('Перед сохранением пользовательского сценария')
                        ->placeholder("total = price * quantity;\nfull_name = string\\concatenate(last_name, ' ', first_name);")
                        ->rows(5)
                        ->columnSpanFull(),
                )),
        ));
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns(array(
                Tables\Columns\ColorColumn::make('color')->label('Цвет')->placeholder('—'),
                Tables\Columns\TextColumn::make('label_plural')->label('Метка (мн. число)')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('label_singular')->label('Метка (ед. число)')->searchable(),
                Tables\Columns\TextColumn::make('code')->label('Название')->color('gray'),
                Tables\Columns\TextColumn::make('entity_type')->label('Тип')->badge()->formatStateUsing(fn (?string $state) => match ($state) {
                    'Base' => 'База',
                    'BasePlus' => 'Base Plus',
                    'Event' => 'Событие',
                    'Person' => 'Личность',
                    'Company' => 'Компания',
                    default => $state,
                }),
                Tables\Columns\TextColumn::make('fields_count')->counts('fields')->label('Полей'),
                Tables\Columns\IconColumn::make('has_stream')->label('Лента')->boolean(),
                Tables\Columns\IconColumn::make('is_disabled')->label('Откл.')->boolean(),
            ))
            ->defaultSort('sort_order')
            ->actions(array(
                Tables\Actions\EditAction::make()->label('Поля, макеты и формулы'),
            ));
    }

    public static function getRelations(): array
    {
        return array(
            FieldsRelationManager::class,
        );
    }

    public static function getPages(): array
    {
        return array(
            'index' => Pages\ListCustomEntities::route('/'),
            'create' => Pages\CreateCustomEntity::route('/create'),
            'edit' => Pages\EditCustomEntity::route('/{record}/edit'),
        );
    }
}