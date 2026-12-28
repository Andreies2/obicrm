<?php

namespace Modules\Counterparties\Filament\Resources\OwnCompanyResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Counterparties\Filament\Resources\OwnCompanyResource;

class CreateOwnCompany extends CreateRecord
{
    protected static string $resource = OwnCompanyResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}