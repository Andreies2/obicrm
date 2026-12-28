<?php
namespace Modules\Warehouse\Filament\Resources\ProductSerialResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
class ListProductSerials extends ListRecords { protected static string $resource = ProductSerialResource::class; protected function getHeaderActions(): array { return [\Modules\Studio\Filament\Actions\SmartImportAction::make('product_serial', 'Серийные номера', \Modules\Warehouse\Models\ProductSerial::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('product_serial', 'Серийные номера', \Modules\Warehouse\Models\ProductSerial::class),
            Actions\CreateAction::make()]; } }
