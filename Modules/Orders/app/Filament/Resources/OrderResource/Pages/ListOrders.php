<?php
namespace Modules\Orders\Filament\Resources\OrderResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Orders\Filament\Resources\OrderResource;
class ListOrders extends ListRecords { protected static string $resource = OrderResource::class; protected function getHeaderActions(): array { return [\Modules\Studio\Filament\Actions\SmartImportAction::make('order', 'Заявки и наряды', \Modules\Orders\Models\Order::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('order', 'Заявки и наряды', \Modules\Orders\Models\Order::class),
            Actions\CreateAction::make()]; } }
