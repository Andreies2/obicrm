<?php

namespace Modules\Fleet\Filament\Pages;

use Filament\Pages\Page;
use Modules\Fleet\Models\Vehicle;

class FleetMapPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';
    protected static ?string $navigationGroup = 'Автопарк и телематика';
    protected static ?string $navigationLabel = 'Карта автопарка';
    protected static ?string $title = 'Карта транспорта (OpenStreetMap)';
    protected static ?int $navigationSort = 20;

    protected static string $view = 'fleet::filament.pages.fleet-map';

    public function getVehiclesForMap(): array
    {
        return Vehicle::with('company')
            ->whereNotNull('last_lat')
            ->whereNotNull('last_lng')
            ->get()
            ->map(fn (Vehicle $v) => [
                'id' => $v->id,
                'plate' => $v->plate_number,
                'model' => trim("{$v->brand} {$v->model}"),
                'company' => $v->company?->name ?? 'Без контрагента',
                'lat' => (float) $v->last_lat,
                'lng' => (float) $v->last_lng,
                'speed' => $v->last_speed ?? 0,
                'ignition' => $v->ignition_on,
                'fuel' => $v->fuel_level,
                'seen' => $v->last_seen_at?->format('d.m.Y H:i') ?? 'нет данных',
            ])
            ->values()
            ->all();
    }
}