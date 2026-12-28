<?php
namespace Modules\Studio\Filament\Resources\CustomDictionaryResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Studio\Filament\Resources\CustomDictionaryResource;
class CreateCustomDictionary extends CreateRecord { protected static string $resource = CustomDictionaryResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}