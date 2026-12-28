<?php

namespace Modules\Billing\Services;

use Illuminate\Support\Carbon;
use Modules\Billing\Models\BankPayment;
use Modules\Billing\Models\Invoice;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Telematics\Models\TelematicsAccount;
use Modules\Telematics\Services\TelematicsSyncService;
use Throwable;

class ClientBankExchangeParser
{
    public static function importFromContent(string $rawContent): array
    {
        if (! mb_check_encoding($rawContent, 'UTF-8')) {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', 'Windows-1251');
        }

        $lines = preg_split("/\r\n|\n|\r/", $rawContent);
        $docs = [];
        $current = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, 'СекцияДокумент=')) {
                $current = ['doc_type' => substr($line, strlen('СекцияДокумент='))];
                continue;
            }
            if ($line === 'КонецДокумента' && is_array($current)) {
                $docs[] = $current;
                $current = null;
                continue;
            }
            if (is_array($current) && str_contains($line, '=')) {
                [$k, $v] = explode('=', $line, 2);
                $current[trim($k)] = trim($v);
            }
        }

        $imported = 0;
        $matchedInvoices = 0;
        $unblockedVehicles = 0;

        foreach ($docs as $doc) {
            // Обрабатываем только входящие поступления (есть ДатаПоступило или заполнен ПлательщикИНН не нашей организации)
            $amount = (float) str_replace(',', '.', $doc['Сумма'] ?? '0');
            if ($amount <= 0 || empty($doc['ДатаПоступило'])) {
                continue;
            }

            $docNum = $doc['Номер'] ?? null;
            $payDate = self::parseRuDate($doc['ДатаПоступило']);
            $payerInn = $doc['ПлательщикИНН'] ?? null;
            $payerName = $doc['Плательщик'] ?? $doc['Плательщик1'] ?? null;
            $purpose = $doc['НазначениеПлатежа'] ?? '';

            // Защита от повторной загрузки одного и того же платежа
            if ($docNum && BankPayment::where('document_number', $docNum)->whereDate('payment_date', $payDate)->where('amount', $amount)->exists()) {
                continue;
            }

            $company = $payerInn ? Company::where('inn', $payerInn)->first() : null;
            $invoice = null;

            if ($company) {
                $company->increment('balance', $amount);

                $invoice = Invoice::where('company_id', $company->id)
                    ->whereIn('status', ['issued', 'overdue', 'draft'])
                    ->where('total_amount', $amount)
                    ->orderBy('issued_at')
                    ->first();

                if ($invoice) {
                    $invoice->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]);
                    $matchedInvoices++;
                }

                // Авторазблокировка ТС контрагента, если долг закрыт (баланс >= 0)
                if ($company->fresh()->balance >= 0) {
                    $unblockedVehicles += self::unblockCompanyVehicles($company);
                }
            }

            BankPayment::create([
                'company_id' => $company?->id,
                'invoice_id' => $invoice?->id,
                'document_number' => $docNum,
                'payment_date' => $payDate,
                'amount' => $amount,
                'payer_inn' => $payerInn,
                'payer_name' => $payerName,
                'purpose' => $purpose,
                'source' => '1c_bank_exchange',
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'matched_invoices' => $matchedInvoices,
            'unblocked_vehicles' => $unblockedVehicles,
        ];
    }

    private static function parseRuDate(string $dateStr): string
    {
        try {
            return Carbon::createFromFormat('d.m.Y', $dateStr)->toDateString();
        } catch (Throwable) {
            return now()->toDateString();
        }
    }

    private static function unblockCompanyVehicles(Company $company): int
    {
        $blocked = Vehicle::where('company_id', $company->id)->where('status', 'blocked')->get();
        $count = 0;

        foreach ($blocked as $vehicle) {
            $vehicle->update(['status' => 'active']);
            $count++;

            if ($vehicle->telematics_provider && $vehicle->telematics_object_id) {
                $account = TelematicsAccount::where('provider', $vehicle->telematics_provider)->where('is_active', true)->first();
                if ($account) {
                    try {
                        TelematicsSyncService::driverFor($account->provider)->setObjectBlocked($account, $vehicle->telematics_object_id, false);
                    } catch (Throwable) {
                    }
                }
            }
        }

        return $count;
    }
}