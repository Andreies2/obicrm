<?php
namespace Modules\Studio\Filament\Resources\CustomEntityRecordResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Studio\Filament\Resources\CustomEntityRecordResource;
class ListCustomEntityRecords extends ListRecords { protected static string $resource = CustomEntityRecordResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
