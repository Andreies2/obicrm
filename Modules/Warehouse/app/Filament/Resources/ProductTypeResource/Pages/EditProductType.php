<?php

namespace Modules\Warehouse\Filament\Resources\ProductTypeResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Warehouse\Filament\Resources\ProductTypeResource;
class EditProductType extends EditRecord { protected static string $resource = ProductTypeResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
