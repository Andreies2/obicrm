<?php
namespace Modules\Warehouse\Filament\Resources\ProductResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Warehouse\Filament\Resources\ProductResource;
class CreateProduct extends CreateRecord { protected static string $resource = ProductResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}