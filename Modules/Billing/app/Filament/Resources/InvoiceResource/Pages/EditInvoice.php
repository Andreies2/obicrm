<?php
namespace Modules\Billing\Filament\Resources\InvoiceResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Billing\Filament\Resources\InvoiceResource;
class EditInvoice extends EditRecord { protected static string $resource = InvoiceResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function afterSave(): void { $this->record->recalculateTotals(); } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}