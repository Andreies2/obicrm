<?php
namespace Modules\Warehouse\Filament\Resources\ProductResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Warehouse\Filament\Resources\ProductResource;
class EditProduct extends EditRecord { protected static string $resource = ProductResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}