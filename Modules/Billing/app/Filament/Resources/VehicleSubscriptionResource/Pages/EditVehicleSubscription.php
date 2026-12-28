<?php
namespace Modules\Billing\Filament\Resources\VehicleSubscriptionResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Billing\Filament\Resources\VehicleSubscriptionResource;
class EditVehicleSubscription extends EditRecord { protected static string $resource = VehicleSubscriptionResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}