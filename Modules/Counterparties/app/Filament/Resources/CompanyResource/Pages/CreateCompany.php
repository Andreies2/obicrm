<?php

namespace Modules\Counterparties\Filament\Resources\CompanyResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Counterparties\Filament\Resources\CompanyResource;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}