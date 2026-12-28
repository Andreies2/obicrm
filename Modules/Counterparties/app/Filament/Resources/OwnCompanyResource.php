<?php

namespace Modules\Counterparties\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Counterparties\Filament\Resources\OwnCompanyResource\Pages;
use Modules\Counterparties\Models\OwnCompany;

class OwnCompanyResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = OwnCompany::class;
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    protected static ?string $navigationGroup = 'Справочники и клиенты';
    protected static ?string $navigationLabel = 'Наши организации';
    protected static ?string $modelLabel = 'Наша организация';
    protected static ?string $pluralModelLabel = 'Наши организации';
    protected static ?int $navigationSort = 20;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Реквизиты поставщика (для счетов и актов 1С)')->schema([
                Forms\Components\TextInput::make('name')->label('Краткое наименование')->required(),
                Forms\Components\TextInput::make('full_name')->label('Полное наименование'),
                Forms\Components\Select::make('tax_system')->label('Налогообложение / НДС')->options([
                    'usn' => 'УСН (Без НДС)',
                    'osno_20' => 'ОСНО (НДС 20%)',
                    'osno_5' => 'УСН с НДС 5%',
                    'osno_7' => 'УСН с НДС 7%',
                ])->default('usn')->required(),
                Forms\Components\TextInput::make('inn')->label('ИНН')->required()->maxLength(12),
                Forms\Components\TextInput::make('kpp')->label('КПП')->maxLength(9),
                Forms\Components\TextInput::make('ogrn')->label('ОГРН / ОГРНИП')->maxLength(15),
                Forms\Components\Textarea::make('legal_address')->label('Юридический адрес')->rows(2)->columnSpanFull(),
            ])->columns(3),

            Forms\Components\Section::make('Банковские реквизиты')->schema([
                Forms\Components\TextInput::make('bank_name')->label('Банк')->required(),
                Forms\Components\TextInput::make('bik')->label('БИК')->required()->maxLength(9),
                Forms\Components\TextInput::make('checking_account')->label('Расчётный счёт')->required()->maxLength(20),
                Forms\Components\TextInput::make('correspondent_account')->label('Корр. счёт')->required()->maxLength(20),
            ])->columns(2),

            Forms\Components\Section::make('Подписанты и факсимиле')->schema([
                Forms\Components\TextInput::make('director_name')->label('Руководитель'),
                Forms\Components\TextInput::make('accountant_name')->label('Главный бухгалтер'),
                Forms\Components\FileUpload::make('stamp_path')->label('Печать (PNG с прозрачностью)')->image()->directory('stamps'),
                Forms\Components\FileUpload::make('signature_path')->label('Подпись (PNG с прозрачностью)')->image()->directory('signatures'),
                Forms\Components\Toggle::make('is_default')->label('Использовать по умолчанию при выставлении счетов')->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Наименование')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('inn')->label('ИНН'),
                Tables\Columns\TextColumn::make('tax_system')->label('Налогообложение'),
                Tables\Columns\IconColumn::make('is_default')->label('По умолчанию')->boolean(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOwnCompanies::route('/'),
            'create' => Pages\CreateOwnCompany::route('/create'),
            'edit' => Pages\EditOwnCompany::route('/{record}/edit'),
        ];
    }
}