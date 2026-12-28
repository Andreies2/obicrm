<?php
namespace Modules\Warehouse\Filament\Resources\WarehouseResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\WarehouseResource;
class ListWarehouses extends ListRecords { protected static string $resource = WarehouseResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
