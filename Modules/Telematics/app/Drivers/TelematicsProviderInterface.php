<?php

namespace Modules\Telematics\Drivers;

use Modules\Telematics\Models\TelematicsAccount;

interface TelematicsProviderInterface
{
    public function fetchObjectsState(TelematicsAccount $account): array;

    public function setObjectBlocked(TelematicsAccount $account, string $objectId, bool $blocked): bool;
}