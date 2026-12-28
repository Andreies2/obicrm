<?php

namespace Modules\Telematics\Services;

use Modules\Fleet\Models\Vehicle;
use Modules\Telematics\Drivers\GlonassoftDriver;
use Modules\Telematics\Drivers\OmnicommDriver;
use Modules\Telematics\Drivers\TelematicsProviderInterface;
use Modules\Telematics\Models\TelematicsAccount;
use Throwable;

class TelematicsSyncService
{
    public static function driverFor(string $provider): TelematicsProviderInterface
    {
        return match ($provider) {
            'omnicomm' => new OmnicommDriver(),
            default => new GlonassoftDriver(),
        };
    }

    public static function syncAccount(TelematicsAccount $account): int
    {
        try {
            $driver = self::driverFor($account->provider);
            $states = $driver->fetchObjectsState($account);
            $updated = 0;

            foreach ($states as $objectId => $data) {
                $count = Vehicle::where('telematics_provider', $account->provider)
                    ->where('telematics_object_id', $objectId)
                    ->update([
                        'last_lat' => $data['lat'],
                        'last_lng' => $data['lng'],
                        'last_speed' => $data['speed'],
                        'ignition_on' => $data['ignition'],
                        'fuel_level' => $data['fuel'],
                        'last_seen_at' => $data['seen_at'],
                    ]);
                $updated += $count;
            }

            $account->update([
                'last_synced_at' => now(),
                'last_error' => null,
            ]);

            return $updated;
        } catch (Throwable $e) {
            $account->update(['last_error' => $e->getMessage()]);
            throw $e;
        }
    }
}