<?php

namespace Modules\Fleet\Filament\Pages;

use Filament\Pages\Page;
use Modules\Fleet\Models\Vehicle;

class FleetMapPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map-pin';
    protected static ?string $navigationGroup = 'Автопарк';
    protected static ?string $navigationLabel = 'Карта автопарка';
    protected static ?string $title = 'Карта автопарка (GPS / ГЛОНАСС)';
    protected static ?int $navigationSort = 20;

    protected static string $view = 'fleet::filament.pages.fleet-map';

    public function getVehiclesProperty()
    {
        return Vehicle::whereNotNull('last_lat')
            ->whereNotNull('last_lng')
            ->get();
    }
}