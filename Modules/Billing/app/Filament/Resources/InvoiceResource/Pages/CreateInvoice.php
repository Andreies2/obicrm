<?php
namespace Modules\Billing\Filament\Resources\InvoiceResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Billing\Filament\Resources\InvoiceResource;
class CreateInvoice extends CreateRecord { protected static string $resource = InvoiceResource::class; protected function afterCreate(): void { $this->record->recalculateTotals(); } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}