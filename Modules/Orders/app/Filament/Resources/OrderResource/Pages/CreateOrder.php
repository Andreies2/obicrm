<?php
namespace Modules\Orders\Filament\Resources\OrderResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Orders\Filament\Resources\OrderResource;
class CreateOrder extends CreateRecord { protected static string $resource = OrderResource::class; protected function afterCreate(): void { $this->record->recalculateTotals(); } }
