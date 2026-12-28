<?php

namespace Modules\Counterparties\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Counterparties\Filament\Resources\CompanyResource\Pages;
use Modules\Counterparties\Filament\Resources\CompanyResource\RelationManagers\ContractsRelationManager;
use Modules\Counterparties\Models\Company;
use Modules\Studio\Services\StudioSchemaBuilder;

class CompanyResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Company::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Справочники и клиенты';
    protected static ?string $navigationLabel = 'Контрагенты';
    protected static ?string $modelLabel = 'Контрагент';
    protected static ?string $pluralModelLabel = 'Контрагенты';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Карточка контрагента')
                ->columnSpanFull()
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Основное и контакты')->schema([
                        Forms\Components\Select::make('type')
                            ->label('Тип контрагента')
                            ->options([
                                'legal' => 'Юридическое лицо',
                                'entrepreneur' => 'Индивидуальный предприниматель',
                                'individual' => 'Физическое лицо',
                            ])
                            ->default('legal')
                            ->required(),
                        Forms\Components\TextInput::make('name')->label('Краткое наименование')->required()->maxLength(255),
                        Forms\Components\TextInput::make('full_name')->label('Полное наименование')->maxLength(255),
                        Forms\Components\TextInput::make('director_name')->label('Руководитель (ФИО)')->maxLength(255),
                        Forms\Components\TextInput::make('phone')->label('Телефон')->tel()->maxLength(50),
                        Forms\Components\TextInput::make('email')->label('Email')->email()->maxLength(255),
                        Forms\Components\Select::make('manager_id')->label('Ответственный менеджер')->relationship('manager', 'name')->searchable()->preload(),
                        Forms\Components\Textarea::make('notes')->label('Комментарий')->columnSpanFull(),
                    ])->columns(2),
                    Forms\Components\Tabs\Tab::make('Реквизиты и банк')->schema([
                        Forms\Components\TextInput::make('inn')->label('ИНН')->maxLength(12),
                        Forms\Components\TextInput::make('kpp')->label('КПП')->maxLength(9),
                        Forms\Components\TextInput::make('ogrn')->label('ОГРН / ОГРНИП')->maxLength(15),
                        Forms\Components\Textarea::make('legal_address')->label('Юридический адрес')->rows(2)->columnSpanFull(),
                        Forms\Components\Textarea::make('actual_address')->label('Фактический адрес')->rows(2)->columnSpanFull(),
                        Forms\Components\TextInput::make('bank_name')->label('Банк')->maxLength(255),
                        Forms\Components\TextInput::make('bik')->label('БИК')->maxLength(9),
                        Forms\Components\TextInput::make('checking_account')->label('Расчётный счёт')->maxLength(20),
                        Forms\Components\TextInput::make('correspondent_account')->label('Корр. счёт')->maxLength(20),
                    ])->columns(3),
                    Forms\Components\Tabs\Tab::make('Финансы')->schema([
                        Forms\Components\TextInput::make('balance')->label('Баланс (₽)')->numeric()->default(0)->prefix('₽'),
                        Forms\Components\TextInput::make('credit_limit')->label('Кредитный лимит (₽)')->numeric()->default(0)->prefix('₽'),
                    ])->columns(2),
                    Forms\Components\Tabs\Tab::make('Дополнительные поля')
                        ->visible(fn () => count(StudioSchemaBuilder::getFormComponents('company')) > 0)
                        ->schema(fn () => StudioSchemaBuilder::getFormComponents('company'))
                        ->columns(2),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Наименование')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('inn')->label('ИНН')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('phone')->label('Телефон')->searchable(),
                Tables\Columns\TextColumn::make('balance')->label('Баланс')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('manager.name')->label('Менеджер'),
                ...StudioSchemaBuilder::getTableColumns('company'),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [ContractsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCompanies::route('/'),
            'create' => Pages\CreateCompany::route('/create'),
            'edit' => Pages\EditCompany::route('/{record}/edit'),
        ];
    }
}