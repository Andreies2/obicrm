<?php

namespace Modules\Warehouse\Filament\Resources\ProductTypeResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Warehouse\Filament\Resources\ProductTypeResource;
class ListProductTypes extends ListRecords { protected static string $resource = ProductTypeResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
