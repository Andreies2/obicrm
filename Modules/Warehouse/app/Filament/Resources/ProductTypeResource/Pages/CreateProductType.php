<?php

namespace Modules\Warehouse\Filament\Resources\ProductTypeResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Warehouse\Filament\Resources\ProductTypeResource;
class CreateProductType extends CreateRecord { protected static string $resource = ProductTypeResource::class; protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
