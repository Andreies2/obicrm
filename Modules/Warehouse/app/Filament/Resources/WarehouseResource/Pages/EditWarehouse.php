<?php
namespace Modules\Warehouse\Filament\Resources\WarehouseResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Warehouse\Filament\Resources\WarehouseResource;
class EditWarehouse extends EditRecord { protected static string $resource = WarehouseResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}