<?php

namespace Modules\Billing\Filament\Resources;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Billing\Filament\Resources\InvoiceResource\Pages;
use Modules\Billing\Models\Invoice;
use Modules\Counterparties\Models\OwnCompany;

class InvoiceResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Invoice::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'Биллинг и 1С';
    protected static ?string $navigationLabel = 'Счета на оплату';
    protected static ?string $modelLabel = 'Счёт на оплату';
    protected static ?string $pluralModelLabel = 'Счета на оплату';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Реквизиты счёта')->schema([
                Forms\Components\TextInput::make('number')
                    ->label('Номер счёта')
                    ->default(fn () => 'СЧ-' . now()->format('Y') . '-' . str_pad((string) (Invoice::max('id') + 1), 5, '0', STR_PAD_LEFT))
                    ->required()
                    ->unique(ignoreRecord: true),
                Forms\Components\DatePicker::make('issued_at')
                    ->label('Дата выставления')
                    ->default(now())
                    ->required(),
                Forms\Components\DatePicker::make('due_at')
                    ->label('Оплатить до')
                    ->default(now()->addDays(5)),
                Forms\Components\Select::make('own_company_id')
                    ->label('Поставщик (наша организация)')
                    ->relationship('ownCompany', 'name')
                    ->default(fn () => OwnCompany::where('is_default', true)->value('id'))
                    ->required(),
                Forms\Components\Select::make('company_id')
                    ->label('Покупатель (контрагент)')
                    ->relationship('company', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('order_id')
                    ->label('Связанная заявка (необязательно)')
                    ->relationship('order', 'number')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('status')
                    ->label('Статус оплаты')
                    ->options([
                        'draft' => 'Черновик',
                        'sent' => 'Выставлен / Отправлен',
                        'under_review' => 'Платёжка на проверке',
                        'paid' => 'Оплачен',
                        'overdue' => 'Просрочен',
                        'cancelled' => 'Отменён',
                    ])
                    ->default('sent')
                    ->required(),
                Forms\Components\FileUpload::make('payment_proof_path')
                    ->label('Платёжное поручение от клиента (PDF / скан)')
                    ->directory('payment_proofs'),
                Forms\Components\Textarea::make('notes')
                    ->label('Комментарий')
                    ->columnSpanFull(),
            ])->columns(3),

            Forms\Components\Section::make('Позиции счёта')->schema([
                Forms\Components\Repeater::make('items')
                    ->label('Товары, работы, абонентская плата')
                    ->relationship()
                    ->schema([
                        Forms\Components\TextInput::make('name')->label('Наименование')->required()->columnSpan(3),
                        Forms\Components\TextInput::make('unit')->label('Ед.')->default('шт')->required(),
                        Forms\Components\TextInput::make('quantity')->label('Кол-во')->numeric()->default(1)->required(),
                        Forms\Components\TextInput::make('price')->label('Цена (₽)')->numeric()->default(0)->prefix('₽')->required(),
                    ])
                    ->columns(6)
                    ->defaultItems(1),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('№ счёта')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('issued_at')->label('Дата')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('company.name')->label('Контрагент')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('total_amount')->label('Сумма')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $state): string => match ($state) {
                    'draft' => 'gray',
                    'sent' => 'info',
                    'under_review' => 'warning',
                    'paid' => 'success',
                    'overdue' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $state) => match ($state) {
                    'draft' => 'Черновик',
                    'sent' => 'Выставлен',
                    'under_review' => 'На проверке',
                    'paid' => 'Оплачен',
                    'overdue' => 'Просрочен',
                    'cancelled' => 'Отменён',
                    default => $state,
                }),
            ])
            ->defaultSort('id', 'desc')
            ->actions([
                Tables\Actions\Action::make('pdf_stamped')
                    ->label('PDF с печатью')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->action(function (Invoice $record) {
                        $record->load(['ownCompany', 'company', 'items']);
                        $pdf = Pdf::loadView('billing::pdf.invoice_1c', ['invoice' => $record, 'withStamp' => true]);
                        return response()->streamDownload(fn () => print($pdf->output()), "Schet_{$record->number}.pdf");
                    }),
                Tables\Actions\Action::make('pdf_plain')
                    ->label('Без печати')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->action(function (Invoice $record) {
                        $record->load(['ownCompany', 'company', 'items']);
                        $pdf = Pdf::loadView('billing::pdf.invoice_1c', ['invoice' => $record, 'withStamp' => false]);
                        return response()->streamDownload(fn () => print($pdf->output()), "Schet_{$record->number}_no_stamp.pdf");
                    }),
                Tables\Actions\Action::make('confirm_paid')
                    ->label('Оплачен')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Invoice $record) => $record->status !== 'paid')
                    ->action(function (Invoice $record) {
                        $record->markAsPaid();
                        Notification::make()->title('Оплата подтверждена, баланс обновлён')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}