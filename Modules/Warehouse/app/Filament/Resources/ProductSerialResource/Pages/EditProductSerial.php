<?php
namespace Modules\Warehouse\Filament\Resources\ProductSerialResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
class EditProductSerial extends EditRecord { protected static string $resource = ProductSerialResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}