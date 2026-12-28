<?php

namespace Modules\Telematics\Drivers;

use Illuminate\Support\Facades\Http;
use Modules\Telematics\Models\TelematicsAccount;

class OmnicommDriver implements TelematicsProviderInterface
{
    public function fetchObjectsState(TelematicsAccount $account): array
    {
        $baseUrl = rtrim($account->api_url, '/');
        $response = Http::timeout(20)
            ->withToken((string) $account->password_or_token)
            ->get("{$baseUrl}/ls/api/v1/profile/objects");

        $response->throw();
        $items = $response->json('objects') ?? $response->json() ?? [];
        $result = [];

        foreach ($items as $item) {
            $id = (string) ($item['vehicleId'] ?? $item['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $result[$id] = [
                'lat' => $item['lat'] ?? ($item['lastPos']['lat'] ?? null),
                'lng' => $item['lon'] ?? $item['lng'] ?? ($item['lastPos']['lon'] ?? null),
                'speed' => (int) ($item['speed'] ?? 0),
                'ignition' => (bool) ($item['ignition'] ?? false),
                'fuel' => isset($item['fuelVolume']) ? (float) $item['fuelVolume'] : null,
                'seen_at' => $item['lastDataTime'] ?? now()->toDateTimeString(),
            ];
        }

        return $result;
    }

    public function setObjectBlocked(TelematicsAccount $account, string $objectId, bool $blocked): bool
    {
        $baseUrl = rtrim($account->api_url, '/');
        $res = Http::timeout(15)
            ->withToken((string) $account->password_or_token)
            ->post("{$baseUrl}/ls/api/v1/objects/{$objectId}/block", [
                'blocked' => $blocked,
            ]);

        return $res->successful();
    }
}