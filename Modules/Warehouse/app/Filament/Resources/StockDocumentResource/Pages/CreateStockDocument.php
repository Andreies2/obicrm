<?php
namespace Modules\Warehouse\Filament\Resources\StockDocumentResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Warehouse\Filament\Resources\StockDocumentResource;
class CreateStockDocument extends CreateRecord { protected static string $resource = StockDocumentResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}