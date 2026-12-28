<?php

namespace Modules\Billing\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Filament\Resources\BankPaymentResource\Pages;
use Modules\Billing\Models\BankPayment;

class BankPaymentResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = BankPayment::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-library';
    protected static ?string $navigationGroup = 'Биллинг и 1С';
    protected static ?string $navigationLabel = 'Банк и выписки 1С';
    protected static ?string $modelLabel = 'Банковский платёж';
    protected static ?string $pluralModelLabel = 'Банковские выписки и платежи';
    protected static ?int $navigationSort = 15;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('company_id')->label('Контрагент')->relationship('company', 'name')->searchable()->preload(),
            Forms\Components\Select::make('invoice_id')->label('Закрытый счёт')->relationship('invoice', 'number')->searchable()->preload(),
            Forms\Components\TextInput::make('document_number')->label('№ платёжного поручения'),
            Forms\Components\DatePicker::make('payment_date')->label('Дата поступления')->default(now())->required(),
            Forms\Components\TextInput::make('amount')->label('Сумма (₽)')->numeric()->required(),
            Forms\Components\TextInput::make('payer_inn')->label('ИНН плательщика'),
            Forms\Components\TextInput::make('payer_name')->label('Наименование плательщика')->columnSpanFull(),
            Forms\Components\Textarea::make('purpose')->label('Назначение платежа')->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('payment_date')->label('Дата')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('document_number')->label('№ ПП')->searchable(),
                Tables\Columns\TextColumn::make('company.name')->label('Контрагент')->placeholder('Не распознан по ИНН')->searchable(),
                Tables\Columns\TextColumn::make('payer_inn')->label('ИНН')->searchable(),
                Tables\Columns\TextColumn::make('amount')->label('Сумма')->money('RUB')->sortable()->weight('bold')->color('success'),
                Tables\Columns\TextColumn::make('invoice.number')->label('Счёт')->badge()->placeholder('На баланс'),
                Tables\Columns\TextColumn::make('purpose')->label('Назначение платежа')->limit(45),
            ])
            ->defaultSort('payment_date', 'desc')
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBankPayments::route('/'),
            'create' => Pages\CreateBankPayment::route('/create'),
            'edit' => Pages\EditBankPayment::route('/{record}/edit'),
        ];
    }
}