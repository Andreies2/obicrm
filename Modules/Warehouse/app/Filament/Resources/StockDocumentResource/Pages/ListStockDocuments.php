<?php
namespace Modules\Warehouse\Filament\Resources\StockDocumentResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\StockDocumentResource;
class ListStockDocuments extends ListRecords { protected static string $resource = StockDocumentResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
