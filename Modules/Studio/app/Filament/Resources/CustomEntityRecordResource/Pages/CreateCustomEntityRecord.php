<?php
namespace Modules\Studio\Filament\Resources\CustomEntityRecordResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Studio\Filament\Resources\CustomEntityRecordResource;
class CreateCustomEntityRecord extends CreateRecord { protected static string $resource = CustomEntityRecordResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}