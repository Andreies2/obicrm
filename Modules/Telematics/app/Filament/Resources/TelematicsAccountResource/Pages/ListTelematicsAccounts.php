<?php
namespace Modules\Telematics\Filament\Resources\TelematicsAccountResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Telematics\Filament\Resources\TelematicsAccountResource;
class ListTelematicsAccounts extends ListRecords { protected static string $resource = TelematicsAccountResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
