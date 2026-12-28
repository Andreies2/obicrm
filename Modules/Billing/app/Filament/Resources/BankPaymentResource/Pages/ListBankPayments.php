<?php

namespace Modules\Billing\Filament\Resources\BankPaymentResource\Pages;

use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Modules\Billing\Filament\Resources\BankPaymentResource;
use Modules\Billing\Services\ClientBankExchangeParser;

class ListBankPayments extends ListRecords
{
    protected static string $resource = BankPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('import_1c_statement')
                ->label('Загрузить выписку 1С (.txt)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->form([
                    Forms\Components\FileUpload::make('statement_file')
                        ->label('Файл выписки 1CClientBankExchange (СберБизнес, Точка, Т-Банк)')
                        ->disk('local')
                        ->directory('bank_statements')
                        ->acceptedFileTypes(['text/plain', '.txt'])
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = $data['statement_file'] ?? null;
                    if (! $path || ! Storage::disk('local')->exists($path)) {
                        Notification::make()->title('Файл выписки не найден')->danger()->send();
                        return;
                    }

                    $content = Storage::disk('local')->get($path);
                    $stats = ClientBankExchangeParser::importFromContent($content);
                    Storage::disk('local')->delete($path);

                    Notification::make()
                        ->title("Выписка обработана: платежей {$stats['imported']}")
                        ->body("Закрыто счетов: {$stats['matched_invoices']}, разблокировано ТС: {$stats['unblocked_vehicles']}")
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}