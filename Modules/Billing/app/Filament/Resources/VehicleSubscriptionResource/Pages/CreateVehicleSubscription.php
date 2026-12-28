<?php
namespace Modules\Billing\Filament\Resources\VehicleSubscriptionResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Billing\Filament\Resources\VehicleSubscriptionResource;
class CreateVehicleSubscription extends CreateRecord { protected static string $resource = VehicleSubscriptionResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}