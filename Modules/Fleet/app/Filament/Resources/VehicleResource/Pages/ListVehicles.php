<?php

namespace Modules\Fleet\Filament\Resources\VehicleResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Fleet\Filament\Resources\VehicleResource;

class ListVehicles extends ListRecords
{
    protected static string $resource = VehicleResource::class;

    protected function getHeaderActions(): array
    {
        return [\Modules\Studio\Filament\Actions\SmartImportAction::make('vehicle', 'Транспортные средства', \Modules\Fleet\Models\Vehicle::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('vehicle', 'Транспортные средства', \Modules\Fleet\Models\Vehicle::class),
            Actions\CreateAction::make()];
    }
}