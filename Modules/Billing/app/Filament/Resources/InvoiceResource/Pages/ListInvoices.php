<?php
namespace Modules\Billing\Filament\Resources\InvoiceResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Billing\Filament\Resources\InvoiceResource;
class ListInvoices extends ListRecords { protected static string $resource = InvoiceResource::class; protected function getHeaderActions(): array { return [\Modules\Studio\Filament\Actions\SmartImportAction::make('invoice', 'Счета на оплату', \Modules\Billing\Models\Invoice::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('invoice', 'Счета на оплату', \Modules\Billing\Models\Invoice::class),
            Actions\CreateAction::make()]; } }
