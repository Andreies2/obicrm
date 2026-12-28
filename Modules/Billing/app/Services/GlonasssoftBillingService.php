<?php

namespace Modules\Billing\Services;

use Modules\Billing\Models\GlonasssoftSubscription;
use Modules\Billing\Models\Invoice;
use Modules\Core\Models\SystemSetting;
use Modules\Counterparties\Models\Company;
use Modules\Telematics\Models\TelematicsAccount;
use Modules\Telematics\Models\GlonasssoftClient;
use Modules\Telematics\Services\GlonasssoftApiService;
use Modules\Telematics\Services\GlonasssoftClientSyncService;

class GlonasssoftBillingService
{
    public static function defaultRates(): array
    {
        return array(
            'base_rate' => (float) SystemSetting::getValue('glonasssoft_base_rate', 500),
            'incoming_retrans_rate' => (float) SystemSetting::getValue('glonasssoft_in_retrans_rate', 250),
            'outgoing_retrans_rate' => (float) SystemSetting::getValue('glonasssoft_out_retrans_rate', 250),
        );
    }

    public static function updateGlobalRates(float $baseRate, float $inRate, float $outRate, bool $applyToExisting = true): void
    {
        SystemSetting::setValue('glonasssoft_base_rate', $baseRate);
        SystemSetting::setValue('glonasssoft_in_retrans_rate', $inRate);
        SystemSetting::setValue('glonasssoft_out_retrans_rate', $outRate);

        if ($applyToExisting) {
            foreach (GlonasssoftSubscription::all() as $sub) {
                $sub->update(array(
                    'base_rate' => $baseRate,
                    'incoming_retrans_rate' => $inRate,
                    'outgoing_retrans_rate' => $outRate,
                ));
            }
        }
    }
    public static function syncAllFromGlonasssoft(): array
    {
        $rates = self::defaultRates();
        $account = TelematicsAccount::where('driver', 'glonasssoft')->where('is_active', true)->first();

        // Сначала подтягиваем всех клиентов из справочника Контрагенты ГЛОНАССSoft
        $gsClients = GlonasssoftClient::all();
        if ($gsClients->isNotEmpty()) {
            foreach ($gsClients as $gsClient) {
                GlonasssoftClientSyncService::pushToSubscriptionBilling($gsClient);
            }
            return array(
                'ok' => true,
                'message' => 'Подтянуто из справочника «Контрагенты ГЛОНАССSoft»: ' . $gsClients->count() . ' клиентов с актуальным количеством объектов.',
            );
        }

        $companies = Company::all();
        $synced = 0;

        foreach ($companies as $company) {
            $ca = is_array($company->custom_attributes) ? $company->custom_attributes : array();
            $agentId = trim((string) ($ca['glonasssoft_agent_id'] ?? ''));

            $sub = GlonasssoftSubscription::firstOrCreate(
                array('company_id' => $company->id),
                array(
                    'glonasssoft_agent_id' => $agentId !== '' ? $agentId : null,
                    'own_vehicles_count' => (int) ($ca['glonasssoft_vehicles_count'] ?? $company->vehicles()->count()),
                    'recycled_vehicles_count' => (int) ($ca['glonasssoft_recycled_count'] ?? 0),
                    'base_rate' => $rates['base_rate'],
                    'incoming_retrans_rate' => $rates['incoming_retrans_rate'],
                    'outgoing_retrans_rate' => $rates['outgoing_retrans_rate'],
                    'glonasssoft_balance' => (float) ($ca['glonasssoft_balance'] ?? 0),
                )
            );

            if ($account && $agentId !== '') {
                $info = GlonasssoftApiService::fetchAgentBillingAndObjects($account, $agentId);
                if ($info['ok']) {
                    $totalVehicles = (int) $info['vehiclesCount'];
                    $inCount = (int) $sub->incoming_retrans_count;
                    $ownCount = max(0, $totalVehicles - $inCount);

                    $sub->update(array(
                        'glonasssoft_agent_id' => $agentId,
                        'own_vehicles_count' => $ownCount,
                        'recycled_vehicles_count' => (int) $info['recycledVehiclesCount'],
                        'glonasssoft_balance' => (float) $info['balance'],
                        'last_synced_at' => now(),
                    ));
                    $synced++;
                }
            } else {
                $sub->save();
            }
        }

        return array(
            'ok' => true,
            'message' => "Синхронизация завершена. Обновлено из ГЛОНАССSoft: {$synced} клиентов.",
        );
    }

    public static function setCompanyBlocked(Company $company, bool $blocked): array
    {
        $company->updateQuietly(array('is_blocked' => $blocked));
        GlonasssoftSubscription::where('company_id', $company->id)->update(array('is_active' => ! $blocked));

        $ca = is_array($company->custom_attributes) ? $company->custom_attributes : array();
        $agentId = trim((string) ($ca['glonasssoft_agent_id'] ?? ''));

        if ($agentId === '') {
            return array(
                'ok' => true,
                'message' => ($blocked ? 'Клиент заблокирован' : 'Клиент разблокирован') . ' в CRM (UUID в ГЛОНАССSoft не привязан).',
            );
        }

        $account = TelematicsAccount::where('driver', 'glonasssoft')->where('is_active', true)->first();
        if (! $account) {
            return array(
                'ok' => false,
                'message' => 'Статус в CRM обновлён, но нет активного сервера ГЛОНАССSoft.',
            );
        }

        $res = GlonasssoftApiService::setClientUsersBlocked($account, $agentId, $blocked);
        return array(
            'ok' => $res['ok'],
            'message' => ($blocked ? 'Блокировка: ' : 'Разблокировка: ') . $res['message'],
        );
    }

    public static function syncCompanyLockByInvoices(Company $company): void
    {
        $hasOverdue = Invoice::where('company_id', $company->id)
            ->where(function ($q) {
                $q->where('status', 'overdue')
                  ->orWhere(function ($q2) {
                      $q2->whereIn('status', array('issued', 'partial'))
                         ->whereNotNull('due_date')
                         ->whereDate('due_date', '<', now()->toDateString());
                  });
            })
            ->exists();

        if ($hasOverdue && ! $company->is_blocked) {
            self::setCompanyBlocked($company, true);
        } elseif (! $hasOverdue && $company->is_blocked) {
            self::setCompanyBlocked($company, false);
        }
    }

    public static function processOverdueClients(): array
    {
        $blockedCount = 0;
        $unblockedCount = 0;

        foreach (Company::all() as $company) {
            $wasBlocked = (bool) $company->is_blocked;
            self::syncCompanyLockByInvoices($company);
            $company->refresh();
            if (! $wasBlocked && $company->is_blocked) {
                $blockedCount++;
            } elseif ($wasBlocked && ! $company->is_blocked) {
                $unblockedCount++;
            }
        }

        return array(
            'ok' => true,
            'message' => "Проверка оплаты завершена. Заблокировано за просрочку: {$blockedCount}, разблокировано после оплаты: {$unblockedCount}.",
        );
    }

    public static function createInvoiceForSubscription(GlonasssoftSubscription $sub, ?string $periodLabel = null): ?Invoice
    {
        $sub->save();
        if ((float) $sub->monthly_total <= 0) {
            return null;
        }

        $period = $periodLabel ?: now()->translatedFormat('F Y');
        $items = array();

        if ($sub->own_vehicles_count > 0) {
            $items[] = array(
                'name' => "Абонентское обслуживание ГЛОНАСС/GPS ({$period})",
                'qty' => (int) $sub->own_vehicles_count,
                'price' => (float) $sub->base_rate,
                'sum' => round($sub->own_vehicles_count * (float) $sub->base_rate, 2),
            );
        }
        if ($sub->incoming_retrans_count > 0) {
            $items[] = array(
                'name' => "Входящая ретрансляция телематики ({$period})",
                'qty' => (int) $sub->incoming_retrans_count,
                'price' => (float) $sub->incoming_retrans_rate,
                'sum' => round($sub->incoming_retrans_count * (float) $sub->incoming_retrans_rate, 2),
            );
        }
        if ($sub->outgoing_retrans_count > 0) {
            $items[] = array(
                'name' => "Исходящая ретрансляция телематики ({$period})",
                'qty' => (int) $sub->outgoing_retrans_count,
                'price' => (float) $sub->outgoing_retrans_rate,
                'sum' => round($sub->outgoing_retrans_count * (float) $sub->outgoing_retrans_rate, 2),
            );
        }

        return Invoice::create(array(
            'number' => 'АБ-' . now()->format('ym') . '-' . str_pad((string) (Invoice::max('id') + 1), 4, '0', STR_PAD_LEFT),
            'company_id' => $sub->company_id,
            'status' => 'issued',
            'issued_at' => now(),
            'due_date' => now()->addDays(5),
            'items' => $items,
            'total_amount' => $sub->monthly_total,
        ));
    }
}