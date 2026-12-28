<?php

namespace Modules\Telematics\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Telematics\Models\TelematicsAccount;
use Throwable;

class GlonasssoftApiService
{
    private static function throttle(int $accountId): void
    {
        $lastKey = "glonasssoft_last_req_{$accountId}";
        $lastMs = (float) Cache::get($lastKey, 0);
        $nowMs = microtime(true) * 1000;
        $diff = $nowMs - $lastMs;

        if ($lastMs > 0 && $diff < 550) {
            usleep((int) ((550 - $diff) * 1000));
        }
        Cache::put($lastKey, microtime(true) * 1000, 60);
    }

    public static function loginAndSaveToken(TelematicsAccount $account): array
    {
        $baseUrl = rtrim((string) ($account->server_url ?: 'https://regions.glonasssoft.ru'), '/');

        if (blank($account->login) || blank($account->password)) {
            return array('ok' => false, 'message' => 'Укажите логин и пароль учётной записи ГЛОНАССSoft.');
        }

        $failKey = "glonasssoft_login_cooldown_{$account->id}";
        if (Cache::has($failKey)) {
            return array('ok' => false, 'message' => 'Пауза 15 сек перед повторной авторизацией (защита от блокировки IP в ГЛОНАССSoft).');
        }

        self::throttle($account->id);

        $resp = Http::withoutVerifying()
            ->timeout(15)
            ->acceptJson()
            ->post("{$baseUrl}/api/v3/auth/login", array(
                'login' => $account->login,
                'password' => $account->password,
            ));

        if ($resp->successful()) {
            $json = $resp->json();
            $authId = $json['AuthId'] ?? $json['authId'] ?? $json['token'] ?? null;
            if (is_string($authId) && $authId !== '') {
                $account->update(array('api_token' => $authId));
                return array('ok' => true, 'token' => $authId, 'base_url' => $baseUrl);
            }
        }

        Cache::put($failKey, true, 15);
        return array(
            'ok' => false,
            'message' => 'Ошибка входа в ГЛОНАССSoft: HTTP ' . $resp->status() . ' — ' . mb_substr($resp->body(), 0, 180),
        );
    }

    public static function requestWithSession(TelematicsAccount $account, string $method, string $path, array $payload = array()): array
    {
        $baseUrl = rtrim((string) ($account->server_url ?: 'https://regions.glonasssoft.ru'), '/');
        $token = trim((string) $account->api_token);

        if ($token === '') {
            $auth = self::loginAndSaveToken($account);
            if (! $auth['ok']) {
                return array('ok' => false, 'message' => $auth['message']);
            }
            $token = $auth['token'];
        }

        self::throttle($account->id);

        $client = Http::withoutVerifying()
            ->timeout(20)
            ->withHeaders(array('X-Auth' => $token))
            ->acceptJson();

        $m = strtoupper($method);
        $resp = match ($m) {
            'GET' => $client->get("{$baseUrl}{$path}", $payload),
            'PUT' => $client->put("{$baseUrl}{$path}", $payload),
            default => $client->post("{$baseUrl}{$path}", $payload),
        };

        if ($resp->status() === 401 && filled($account->login) && filled($account->password)) {
            $reAuth = self::loginAndSaveToken($account);
            if (! $reAuth['ok']) {
                return array('ok' => false, 'message' => $reAuth['message']);
            }

            self::throttle($account->id);
            $client2 = Http::withoutVerifying()
                ->timeout(20)
                ->withHeaders(array('X-Auth' => $reAuth['token']))
                ->acceptJson();

            $resp = match ($m) {
                'GET' => $client2->get("{$baseUrl}{$path}", $payload),
                'PUT' => $client2->put("{$baseUrl}{$path}", $payload),
                default => $client2->post("{$baseUrl}{$path}", $payload),
            };
        }

        if (! $resp->successful()) {
            return array(
                'ok' => false,
                'status' => $resp->status(),
                'message' => 'Ответ сервера ГЛОНАССSoft: HTTP ' . $resp->status() . ' — ' . mb_substr($resp->body(), 0, 180),
            );
        }

        return array('ok' => true, 'data' => $resp->json());
    }
    public static function checkOrRefreshToken(TelematicsAccount $account): array
    {
        $baseUrl = rtrim((string) ($account->server_url ?: 'https://regions.glonasssoft.ru'), '/');
        $token = trim((string) $account->api_token);

        if ($token !== '') {
            self::throttle($account->id);
            $checkResp = Http::withoutVerifying()
                ->timeout(12)
                ->withHeaders(array('X-Auth' => $token))
                ->acceptJson()
                ->get("{$baseUrl}/api/v3/auth/check");

            if ($checkResp->status() === 200) {
                return array('ok' => true, 'token' => $token, 'base_url' => $baseUrl, 'checked' => true);
            }
        }

        return self::loginAndSaveToken($account);
    }

    public static function testConnection(TelematicsAccount $account): array
    {
        return Cache::lock("glonasssoft_lock_{$account->id}", 15)->block(5, function () use ($account) {
            try {
                if ($account->driver !== 'glonasssoft') {
                    $msg = filled($account->api_token) ? 'Токен подключения задан.' : 'Не указан токен.';
                    $account->update(array('last_sync_status' => $msg));
                    return array('ok' => filled($account->api_token), 'message' => $msg);
                }

                $authCheck = self::checkOrRefreshToken($account);
                if (! $authCheck['ok']) {
                    $account->update(array('last_sync_status' => $authCheck['message']));
                    return $authCheck;
                }

                $res = self::requestWithSession($account, 'POST', '/api/v3/vehicles/find', array());
                if (! $res['ok']) {
                    $res = self::requestWithSession($account, 'GET', '/api/v3/vehicles', array());
                }

                if (! $res['ok']) {
                    $account->update(array('last_sync_status' => $res['message']));
                    return $res;
                }

                $count = is_array($res['data']) ? count($res['data']) : 0;
                $msg = "Соединение с ГЛОНАССSoft активно (сессия X-Auth продлена). Доступно ТС: {$count}.";
                $account->update(array('last_sync_status' => $msg));
                return array('ok' => true, 'message' => $msg, 'count' => $count);
            } catch (Throwable $e) {
                $err = 'Сбой соединения: ' . $e->getMessage();
                $account->update(array('last_sync_status' => $err));
                return array('ok' => false, 'message' => $err);
            }
        });
    }

    public static function fetchAgentBillingAndObjects(TelematicsAccount $account, string $clientId): array
    {
        if (trim($clientId) === '') {
            return array('ok' => false, 'message' => 'У клиента не указан UUID (agentId) в ГЛОНАССSoft.');
        }

        $res = self::requestWithSession($account, 'GET', "/api/v3/agents/info/{$clientId}", array('include' => 7));
        if (! $res['ok'] || ! is_array($res['data'])) {
            return array('ok' => false, 'message' => $res['message'] ?? 'Не удалось получить данные биллинга клиента.');
        }

        $d = $res['data'];
        return array(
            'ok' => true,
            'vehiclesCount' => (int) ($d['vehiclesCount'] ?? 0),
            'recycledVehiclesCount' => (int) ($d['recycledVehiclesCount'] ?? 0),
            'balance' => (float) ($d['balance'] ?? 0),
            'permissibleBalance' => (float) ($d['permissibleBalance'] ?? 0),
            'defermentDays' => (int) ($d['defermentDays'] ?? 0),
            'CalculationType' => (string) ($d['CalculationType'] ?? 'Money'),
        );
    }

    public static function syncAgents(TelematicsAccount $account, ?string $parentId = null): array
    {
        return Cache::lock("glonasssoft_agents_lock_{$account->id}", 60)->block(5, function () use ($account, $parentId) {
            try {
                if ($account->driver !== 'glonasssoft') {
                    return array('ok' => false, 'message' => 'Импорт клиентов доступен для драйвера ГЛОНАССSoft API v3.');
                }

                $payload = filled($parentId) ? array('parentId' => $parentId) : new \stdClass();
                $listRes = self::requestWithSession($account, 'POST', '/api/v3/agents/find', (array) $payload);

                if (! $listRes['ok'] || ! is_array($listRes['data'])) {
                    return array('ok' => false, 'message' => $listRes['message'] ?? 'Не удалось получить список клиентов из ГЛОНАССSoft.');
                }

                $created = 0;
                $updated = 0;

                foreach ($listRes['data'] as $row) {
                    $agentId = trim((string) ($row['agentId'] ?? ''));
                    $shortName = trim((string) ($row['name'] ?? ''));
                    if ($agentId === '' && $shortName === '') {
                        continue;
                    }

                    $detail = $row;
                    if ($agentId !== '') {
                        $detRes = self::requestWithSession($account, 'GET', "/api/v3/agents/{$agentId}", array('agentId' => $agentId));
                        if ($detRes['ok'] && is_array($detRes['data'])) {
                            $detail = array_merge($row, $detRes['data']);
                        }
                    }

                    // Извлекаем реквизиты (включая RegionalData, если переданы)
                    $regFields = array();
                    if (! empty($detail['RegionalData']) && is_array($detail['RegionalData'])) {
                        foreach ($detail['RegionalData'] as $rd) {
                            foreach ($rd['groups'] ?? array() as $grp) {
                                foreach ($grp['fields'] ?? array() as $fld) {
                                    if (! empty($fld['name'])) {
                                        $regFields[strtolower((string) $fld['name'])] = $fld['value'] ?? null;
                                    }
                                }
                            }
                        }
                    }

                    $inn = trim((string) ($detail['inn'] ?? $regFields['inn'] ?? ''));
                    $kpp = trim((string) ($detail['kpp'] ?? $regFields['kpp'] ?? ''));
                    $fullName = trim((string) ($detail['fullName'] ?? ''));
                    $name = $shortName !== '' ? $shortName : ($fullName !== '' ? $fullName : "Клиент {$agentId}");
                    $email = trim((string) ($detail['email'] ?? ''));
                    $address = trim((string) ($detail['address'] ?? $detail['addressFact'] ?? $regFields['address'] ?? ''));
                    $director = trim((string) ($detail['director'] ?? $regFields['director'] ?? ''));
                    $isBlocked = isset($row['status']) && (int) $row['status'] === 0;

                    $company = Company::query()
                        ->when($inn !== '', fn ($q) => $q->where('inn', $inn))
                        ->when($inn === '' && $name !== '', fn ($q) => $q->where('name', $name))
                        ->first();

                    $attrs = array(
                        'name' => $name,
                        'inn' => $inn !== '' ? $inn : ($company?->inn),
                        'kpp' => $kpp !== '' ? $kpp : ($company?->kpp),
                        'email' => $email !== '' ? $email : ($company?->email),
                        'legal_address' => $address !== '' ? $address : ($company?->legal_address),
                        'is_blocked' => $isBlocked,
                    );

                    $custom = is_array($company?->custom_attributes) ? $company->custom_attributes : array();
                    $custom['glonasssoft_agent_id'] = $agentId;
                    if ($fullName !== '') {
                        $custom['full_name'] = $fullName;
                    }
                    if ($director !== '') {
                        $custom['director'] = $director;
                    }
                    foreach (array('bankName', 'bankBIK', 'bankRS', 'bankKS', 'region', 'city') as $rk) {
                        $val = $detail[$rk] ?? $regFields[strtolower($rk)] ?? null;
                        if (filled($val)) {
                            $custom[$rk] = $val;
                        }
                    }
                    $attrs['custom_attributes'] = $custom;

                    if ($company) {
                        $company->update($attrs);
                        $updated++;
                    } else {
                        Company::create($attrs);
                        $created++;
                    }
                }

                $msg = "Клиенты из ГЛОНАССSoft загружены: создано {$created}, обновлено {$updated}.";
                $account->update(array('last_sync_at' => now(), 'last_sync_status' => $msg));
                return array('ok' => true, 'message' => $msg);
            } catch (Throwable $e) {
                return array('ok' => false, 'message' => 'Ошибка загрузки клиентов: ' . $e->getMessage());
            }
        });
    }

    public static function setClientUsersBlocked(TelematicsAccount $account, string $agentId, bool $blocked): array
    {
        if (trim($agentId) === '') {
            return array('ok' => false, 'message' => 'У клиента не указан UUID (agentId) в ГЛОНАССSoft.');
        }

        return Cache::lock("glonasssoft_users_lock_{$agentId}", 45)->block(5, function () use ($account, $agentId, $blocked) {
            try {
                // 1. Получаем список пользователей клиента через POST /api/v3/users/find
                $findRes = self::requestWithSession($account, 'POST', '/api/v3/users/find', array(
                    'parentId' => $agentId,
                    'userId' => null,
                    'login' => null,
                    'email' => null,
                ));

                if (! $findRes['ok'] || ! is_array($findRes['data'])) {
                    return array('ok' => false, 'message' => $findRes['message'] ?? 'Не удалось получить список пользователей клиента.');
                }

                $usersList = $findRes['data'];
                if (empty($usersList)) {
                    return array('ok' => true, 'count' => 0, 'message' => 'У данного клиента в ГЛОНАССSoft не найдено пользователей.');
                }

                $processed = 0;
                $errors = array();

                foreach ($usersList as $uRow) {
                    $guid = trim((string) ($uRow['id'] ?? ''));
                    if ($guid === '') {
                        continue;
                    }

                    // 2. Обязательно забираем полную карточку пользователя GET /api/v3/users/{GUID}, чтобы не стереть поля при PUT
                    $fullRes = self::requestWithSession($account, 'GET', "/api/v3/users/{$guid}");
                    if (! $fullRes['ok'] || ! is_array($fullRes['data'])) {
                        $errors[] = ($uRow['login'] ?? $guid) . ': ' . ($fullRes['message'] ?? 'ошибка чтения карточки');
                        continue;
                    }

                    $userPayload = $fullRes['data'];
                    // status: 4 - блокирован, 2 - активен; isEnabled: false/true
                    $userPayload['isEnabled'] = ! $blocked;
                    $userPayload['status'] = $blocked ? 4 : 2;

                    // 3. Сохраняем полный объект пользователя обратно через PUT /api/v3/users/{GUID}
                    $putRes = self::requestWithSession($account, 'PUT', "/api/v3/users/{$guid}", $userPayload);
                    if (! $putRes['ok']) {
                        $putRes = self::requestWithSession($account, 'POST', "/api/v3/users/{$guid}", $userPayload);
                    }

                    if ($putRes['ok']) {
                        $processed++;
                    } else {
                        $errors[] = ($uRow['login'] ?? $guid) . ': ' . ($putRes['message'] ?? 'ошибка сохранения');
                    }
                }

                $actionLabel = $blocked ? 'Заблокировано' : 'Разблокировано';
                $msg = "{$actionLabel} пользователей в ГЛОНАССSoft: {$processed} из " . count($usersList) . '.';
                if (! empty($errors)) {
                    $msg .= ' Ошибки: ' . implode('; ', $errors);
                }

                return array(
                    'ok' => $processed > 0 || empty($errors),
                    'count' => $processed,
                    'message' => $msg,
                );
            } catch (Throwable $e) {
                return array('ok' => false, 'message' => 'Сбой управления пользователями ГЛОНАССSoft: ' . $e->getMessage());
            }
        });
    }

    public static function syncVehicles(TelematicsAccount $account): array
    {
        return Cache::lock("glonasssoft_lock_{$account->id}", 30)->block(5, function () use ($account) {
            try {
                if ($account->driver !== 'glonasssoft') {
                    $account->update(array('last_sync_at' => now(), 'last_sync_status' => 'Синхронизация выполнена'));
                    return array('ok' => true, 'message' => 'Синхронизация выполнена.');
                }

                $authCheck = self::checkOrRefreshToken($account);
                if (! $authCheck['ok']) {
                    $account->update(array('last_sync_status' => $authCheck['message']));
                    return $authCheck;
                }

                $res = self::requestWithSession($account, 'POST', '/api/v3/vehicles/find', array());
                if (! $res['ok']) {
                    $res = self::requestWithSession($account, 'GET', '/api/v3/vehicles', array());
                }

                if (! $res['ok'] || ! is_array($res['data'])) {
                    $err = $res['message'] ?? 'Некорректный ответ API ГЛОНАССSoft.';
                    $account->update(array('last_sync_status' => $err));
                    return array('ok' => false, 'message' => $err);
                }

                $updated = 0;
                $created = 0;

                foreach ($res['data'] as $item) {
                    $plate = trim((string) ($item['number'] ?? $item['plateNumber'] ?? $item['name'] ?? ''));
                    $imei = trim((string) ($item['imei'] ?? ''));
                    $last = $item['lastData'] ?? $item;

                    $lat = $last['latitude'] ?? $last['lat'] ?? null;
                    $lng = $last['longitude'] ?? $last['lon'] ?? $last['lng'] ?? null;
                    $speed = $last['speed'] ?? 0;

                    if ($plate === '' && $imei === '') {
                        continue;
                    }

                    $vehicle = Vehicle::query()
                        ->when($plate !== '', fn ($q) => $q->where('plate_number', $plate))
                        ->when($imei !== '', fn ($q) => $q->orWhere('tracker_imei', $imei))
                        ->first();

                    if (! $vehicle && $account->auto_create_vehicles && $plate !== '') {
                        $vehicle = Vehicle::create(array(
                            'plate_number' => $plate,
                            'brand' => (string) ($item['brand'] ?? 'ГЛОНАССSoft'),
                            'model' => (string) ($item['model'] ?? ''),
                            'tracker_imei' => $imei !== '' ? $imei : null,
                            'status' => 'active',
                        ));
                        $created++;
                    }

                    if ($vehicle) {
                        $upd = array('last_seen_at' => now());
                        if ($lat !== null && $lng !== null) {
                            $upd['last_lat'] = (float) $lat;
                            $upd['last_lng'] = (float) $lng;
                            $upd['last_speed'] = (float) $speed;
                        }
                        if ($imei !== '' && empty($vehicle->tracker_imei)) {
                            $upd['tracker_imei'] = $imei;
                        }
                        $vehicle->update($upd);
                        $updated++;
                    }
                }

                $statusText = "Обновлено ТС: {$updated}, создано новых: {$created}";
                $account->update(array(
                    'last_sync_at' => now(),
                    'last_sync_status' => $statusText,
                ));

                return array('ok' => true, 'message' => "Синхронизация ГЛОНАССSoft завершена. {$statusText}.");
            } catch (Throwable $e) {
                return array('ok' => false, 'message' => 'Ошибка синхронизации: ' . $e->getMessage());
            }
        });
    }
}