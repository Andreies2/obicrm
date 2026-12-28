<?php

namespace Modules\Telematics\Drivers;

use Illuminate\Support\Facades\Http;
use Modules\Telematics\Models\TelematicsAccount;

class GlonassoftDriver implements TelematicsProviderInterface
{
    private function authenticate(TelematicsAccount $account): string
    {
        $baseUrl = rtrim($account->api_url, '/');
        if (empty($account->login)) {
            return (string) $account->password_or_token;
        }

        $res = Http::timeout(15)->post("{$baseUrl}/api/v3/auth/login", [
            'login' => $account->login,
            'password' => $account->password_or_token,
        ]);

        return $res->json('AuthId') ?? $res->json('token') ?? (string) $account->password_or_token;
    }

    public function fetchObjectsState(TelematicsAccount $account): array
    {
        $baseUrl = rtrim($account->api_url, '/');
        $token = $this->authenticate($account);

        $response = Http::timeout(20)
            ->withHeaders(['X-Auth' => $token, 'Authorization' => "Bearer {$token}"])
            ->get("{$baseUrl}/api/v3/vehicles/lastdata");

        $response->throw();
        $items = $response->json() ?? [];
        $result = [];

        foreach ($items as $item) {
            $id = (string) ($item['vehicleId'] ?? $item['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $result[$id] = [
                'lat' => $item['latitude'] ?? $item['lat'] ?? null,
                'lng' => $item['longitude'] ?? $item['lon'] ?? $item['lng'] ?? null,
                'speed' => (int) ($item['speed'] ?? 0),
                'ignition' => (bool) ($item['ignition'] ?? false),
                'fuel' => isset($item['fuel']) ? (float) $item['fuel'] : null,
                'seen_at' => $item['time'] ?? now()->toDateTimeString(),
            ];
        }

        return $result;
    }

    public function setObjectBlocked(TelematicsAccount $account, string $objectId, bool $blocked): bool
    {
        $baseUrl = rtrim($account->api_url, '/');
        $token = $this->authenticate($account);

        $res = Http::timeout(15)
            ->withHeaders(['X-Auth' => $token, 'Authorization' => "Bearer {$token}"])
            ->post("{$baseUrl}/api/v3/vehicles/{$objectId}/status", [
                'isBlocked' => $blocked,
            ]);

        return $res->successful();
    }
}