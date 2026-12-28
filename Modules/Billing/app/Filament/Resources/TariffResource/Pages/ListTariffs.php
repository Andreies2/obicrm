<?php
namespace Modules\Billing\Filament\Resources\TariffResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Billing\Filament\Resources\TariffResource;
class ListTariffs extends ListRecords { protected static string $resource = TariffResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
