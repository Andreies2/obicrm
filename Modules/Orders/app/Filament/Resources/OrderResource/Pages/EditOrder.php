<?php
namespace Modules\Orders\Filament\Resources\OrderResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Orders\Filament\Resources\OrderResource;
class EditOrder extends EditRecord { protected static string $resource = OrderResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function afterSave(): void { $this->record->recalculateTotals(); } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}