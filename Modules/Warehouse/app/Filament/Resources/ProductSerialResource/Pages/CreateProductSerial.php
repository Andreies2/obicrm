<?php
namespace Modules\Warehouse\Filament\Resources\ProductSerialResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
class CreateProductSerial extends CreateRecord { protected static string $resource = ProductSerialResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}