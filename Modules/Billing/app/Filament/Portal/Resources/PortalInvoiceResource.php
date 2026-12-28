<?php

namespace Modules\Billing\Filament\Portal\Resources;

use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Billing\Filament\Portal\Resources\PortalInvoiceResource\Pages;
use Modules\Billing\Models\Invoice;

class PortalInvoiceResource extends Resource
{
    protected static bool $hasTitleCaseModelLabel = false;
    protected static ?string $model = Invoice::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Мои счета (1С)';
    protected static ?string $modelLabel = 'Счёт';
    protected static ?string $pluralModelLabel = 'Мои счета';
    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();
        return parent::getEloquentQuery()
            ->when(! $user?->hasRole('super_admin'), fn (Builder $q) => $q->where('company_id', $user?->company_id ?? 0));
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('№ счёта')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('issued_at')->label('От')->date('d.m.Y')->sortable(),
                Tables\Columns\TextColumn::make('due_at')->label('Оплатить до')->date('d.m.Y'),
                Tables\Columns\TextColumn::make('total_amount')->label('Сумма')->money('RUB')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('Статус')->badge()->color(fn (string $s) => match ($s) {
                    'sent' => 'info',
                    'under_review' => 'warning',
                    'paid' => 'success',
                    'overdue' => 'danger',
                    default => 'gray',
                })->formatStateUsing(fn (string $s) => match ($s) {
                    'draft' => 'Черновик',
                    'sent' => 'К оплате',
                    'under_review' => 'Платёжка на проверке',
                    'paid' => 'Оплачен',
                    'overdue' => 'Просрочен',
                    default => $s,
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
                Tables\Actions\Action::make('upload_proof')
                    ->label('Загрузить платёжку')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->visible(fn (Invoice $record) => in_array($record->status, ['sent', 'overdue']))
                    ->form([
                        Forms\Components\FileUpload::make('payment_proof_path')
                            ->label('Файл платёжного поручения (PDF / JPG / PNG)')
                            ->directory('payment_proofs')
                            ->required(),
                    ])
                    ->action(function (Invoice $record, array $data) {
                        $record->update([
                            'payment_proof_path' => $data['payment_proof_path'],
                            'status' => 'under_review',
                        ]);
                        Notification::make()->title('Платёжное поручение отправлено на проверку менеджеру')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPortalInvoices::route('/'),
        ];
    }
}