<?php

namespace Modules\Counterparties\Filament\Resources\OwnCompanyResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Counterparties\Filament\Resources\OwnCompanyResource;

class EditOwnCompany extends EditRecord
{
    protected static string $resource = OwnCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}