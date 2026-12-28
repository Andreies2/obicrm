<?php
namespace Modules\Billing\Filament\Resources\TariffResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Billing\Filament\Resources\TariffResource;
class EditTariff extends EditRecord { protected static string $resource = TariffResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}