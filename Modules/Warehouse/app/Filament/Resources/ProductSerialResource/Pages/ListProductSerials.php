<?php
namespace Modules\Warehouse\Filament\Resources\ProductSerialResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
class ListProductSerials extends ListRecords { protected static string $resource = ProductSerialResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
