<?php

namespace Modules\Counterparties\Filament\Resources\CompanyResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Counterparties\Filament\Resources\CompanyResource;

class ListCompanies extends ListRecords
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [\Modules\Studio\Filament\Actions\SmartImportAction::make('company', 'Контрагенты', \Modules\Counterparties\Models\Company::class),
            \Modules\Studio\Filament\Actions\SmartExportAction::make('company', 'Контрагенты', \Modules\Counterparties\Models\Company::class),
            Actions\CreateAction::make()];
    }
}