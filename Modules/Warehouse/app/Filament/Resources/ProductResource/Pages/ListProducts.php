<?php
namespace Modules\Warehouse\Filament\Resources\ProductResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\ProductResource;
class ListProducts extends ListRecords { protected static string $resource = ProductResource::class; protected function getHeaderActions(): array { return [\Modules\Studio\Filament\Actions\SmartImportAction::make('product', 'Номенклатура и услуги', \Modules\Warehouse\Models\Product::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('product', 'Номенклатура и услуги', \Modules\Warehouse\Models\Product::class),
            Actions\CreateAction::make()]; } }
