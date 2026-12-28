<?php
namespace Modules\Warehouse\Filament\Resources\StockDocumentResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Warehouse\Filament\Resources\StockDocumentResource;
class EditStockDocument extends EditRecord { protected static string $resource = StockDocumentResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}