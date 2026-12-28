<?php
namespace Modules\Telematics\Filament\Resources\TelematicsAccountResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Telematics\Filament\Resources\TelematicsAccountResource;
class EditTelematicsAccount extends EditRecord { protected static string $resource = TelematicsAccountResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}