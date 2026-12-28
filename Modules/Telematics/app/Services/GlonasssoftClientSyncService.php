<?php

namespace Modules\Telematics\Services;

use Modules\Billing\Models\GlonasssoftSubscription;
use Modules\Billing\Services\GlonasssoftBillingService;
use Modules\Counterparties\Models\Company;
use Modules\Telematics\Models\GlonasssoftClient;
use Modules\Telematics\Models\TelematicsAccount;
use Throwable;

class GlonasssoftClientSyncService
{
    public static function getActiveAccount(): ?TelematicsAccount
    {
        return TelematicsAccount::where('driver', 'glonasssoft')->where('is_active', true)->first();
    }

    public static function pullClientsFromGlonasssoft(): array
    {
        $account = self::getActiveAccount();
        if (! $account) {
            return array('ok' => false, 'message' => 'Не найден активный сервер ГЛОНАССSoft в разделе Администрирование.');
        }

        try {
            $listRes = GlonasssoftApiService::requestWithSession($account, 'POST', '/api/v3/agents/find', array());
            if (! $listRes['ok'] || ! is_array($listRes['data'])) {
                return array('ok' => false, 'message' => $listRes['message'] ?? 'Не удалось получить список клиентов из ГЛОНАССSoft.');
            }

            $created = 0;
            $updated = 0;

            foreach ($listRes['data'] as $row) {
                $agentId = trim((string) ($row['agentId'] ?? ''));
                if ($agentId === '') {
                    continue;
                }

                $detail = $row;
                $detRes = GlonasssoftApiService::requestWithSession($account, 'GET', "/api/v3/agents/{$agentId}", array('agentId' => $agentId));
                if ($detRes['ok'] && is_array($detRes['data'])) {
                    $detail = array_merge($row, $detRes['data']);
                }

                $info = GlonasssoftApiService::fetchAgentBillingAndObjects($account, $agentId);

                // Получаем логины пользователей клиента через POST /api/v3/users/find
                $usersRes = GlonasssoftApiService::requestWithSession($account, 'POST', '/api/v3/users/find', array(
                    'parentId' => $agentId,
                    'userId' => null,
                    'login' => null,
                    'email' => null,
                ));
                $usersList = ($usersRes['ok'] && is_array($usersRes['data'])) ? $usersRes['data'] : array();
                $primaryLogin = '';
                foreach ($usersList as $u) {
                    if (! empty($u['login'])) {
                        $primaryLogin = trim((string) $u['login']);
                        break;
                    }
                }

                $inn = trim((string) ($detail['inn'] ?? ''));
                $name = trim((string) ($detail['name'] ?? $detail['fullName'] ?? "Клиент {$agentId}"));

                $company = Company::query()
                    ->when($inn !== '', fn ($q) => $q->where('inn', $inn))
                    ->when($inn === '' && $name !== '', fn ($q) => $q->where('name', $name))
                    ->first();

                $existing = GlonasssoftClient::where('agent_id', $agentId)->first();

                $payload = array(
                    'company_id' => $company?->id ?? $existing?->company_id,
                    'parent_id' => trim((string) ($detail['parentId'] ?? '')),
                    'name' => $name,
                    'full_name' => trim((string) ($detail['fullName'] ?? '')),
                    'inn' => $inn !== '' ? $inn : null,
                    'kpp' => trim((string) ($detail['kpp'] ?? '')) ?: null,
                    'email' => trim((string) ($detail['email'] ?? '')) ?: null,
                    'director' => trim((string) ($detail['director'] ?? '')) ?: null,
                    'address' => trim((string) ($detail['address'] ?? $detail['addressFact'] ?? '')) ?: null,
                    'glonasssoft_login' => $primaryLogin !== '' ? $primaryLogin : ($existing?->glonasssoft_login),
                    'users_list' => $usersList,
                    'vehicles_count' => $info['ok'] ? (int) $info['vehiclesCount'] : ($existing?->vehicles_count ?? 0),
                    'recycled_vehicles_count' => $info['ok'] ? (int) $info['recycledVehiclesCount'] : ($existing?->recycled_vehicles_count ?? 0),
                    'balance' => $info['ok'] ? (float) $info['balance'] : ($existing?->balance ?? 0),
                    'deferment_days' => $info['ok'] ? (int) $info['defermentDays'] : ($existing?->deferment_days ?? 0),
                    'is_blocked' => isset($row['status']) && (int) $row['status'] === 0,
                    'last_synced_at' => now(),
                );

                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                } else {
                    GlonasssoftClient::create(array_merge(array('agent_id' => $agentId), $payload));
                    $created++;
                }
            }

            return array(
                'ok' => true,
                'message' => "Загружено из ГЛОНАССSoft: создано {$created}, обновлено {$updated}.",
            );
        } catch (Throwable $e) {
            return array('ok' => false, 'message' => 'Ошибка загрузки клиентов: ' . $e->getMessage());
        }
    }

    public static function toggleClientBlock(GlonasssoftClient $client, bool $blocked): array
    {
        $account = self::getActiveAccount();
        if (! $account) {
            return array('ok' => false, 'message' => 'Не найден активный сервер ГЛОНАССSoft.');
        }

        $res = GlonasssoftApiService::setClientUsersBlocked($account, $client->agent_id, $blocked);
        if ($res['ok']) {
            $client->update(array('is_blocked' => $blocked));
            if ($client->company) {
                $client->company->updateQuietly(array('is_blocked' => $blocked));
            }
            GlonasssoftSubscription::where('glonasssoft_agent_id', $client->agent_id)
                ->update(array('is_active' => ! $blocked));
        }

        return $res;
    }

    public static function pushToSubscriptionBilling(GlonasssoftClient $client): GlonasssoftSubscription
    {
        $company = $client->company;
        if (! $company) {
            $company = Company::firstOrCreate(
                array('name' => $client->name),
                array(
                    'inn' => $client->inn,
                    'kpp' => $client->kpp,
                    'email' => $client->email,
                    'legal_address' => $client->address,
                    'is_blocked' => $client->is_blocked,
                    'custom_attributes' => array('glonasssoft_agent_id' => $client->agent_id),
                )
            );
            $client->update(array('company_id' => $company->id));
        }

        $rates = GlonasssoftBillingService::defaultRates();
        $sub = GlonasssoftSubscription::firstOrNew(array('company_id' => $company->id));

        if (! $sub->exists) {
            $sub->base_rate = $rates['base_rate'];
            $sub->incoming_retrans_rate = $rates['incoming_retrans_rate'];
            $sub->outgoing_retrans_rate = $rates['outgoing_retrans_rate'];
        }

        $inCount = (int) ($sub->incoming_retrans_count ?? 0);
        $sub->glonasssoft_agent_id = $client->agent_id;
        $sub->own_vehicles_count = max(0, (int) $client->vehicles_count - $inCount);
        $sub->recycled_vehicles_count = (int) $client->recycled_vehicles_count;
        $sub->glonasssoft_balance = (float) $client->balance;
        $sub->is_active = ! $client->is_blocked;
        $sub->last_synced_at = now();
        $sub->save();

        return $sub;
    }
}