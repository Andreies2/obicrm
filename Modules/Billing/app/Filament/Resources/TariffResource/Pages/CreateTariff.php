<?php
namespace Modules\Billing\Filament\Resources\TariffResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Billing\Filament\Resources\TariffResource;
class CreateTariff extends CreateRecord { protected static string $resource = TariffResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}