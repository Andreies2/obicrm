<?php

namespace Modules\Counterparties\Filament\Resources\OwnCompanyResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Counterparties\Filament\Resources\OwnCompanyResource;

class ListOwnCompanies extends ListRecords
{
    protected static string $resource = OwnCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}