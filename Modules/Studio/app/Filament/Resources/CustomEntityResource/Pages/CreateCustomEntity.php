<?php

namespace Modules\Studio\Filament\Resources\CustomEntityResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Studio\Filament\Resources\CustomEntityResource;

class CreateCustomEntity extends CreateRecord
{
    protected static string $resource = CustomEntityResource::class;
    protected static ?string $title = 'Создать объект';

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}