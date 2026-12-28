<?php
namespace Modules\Telematics\Filament\Resources\TelematicsAccountResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Telematics\Filament\Resources\TelematicsAccountResource;
class CreateTelematicsAccount extends CreateRecord { protected static string $resource = TelematicsAccountResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}