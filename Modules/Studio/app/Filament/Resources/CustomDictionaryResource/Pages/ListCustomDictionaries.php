<?php
namespace Modules\Studio\Filament\Resources\CustomDictionaryResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Studio\Filament\Resources\CustomDictionaryResource;
class ListCustomDictionaries extends ListRecords { protected static string $resource = CustomDictionaryResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
