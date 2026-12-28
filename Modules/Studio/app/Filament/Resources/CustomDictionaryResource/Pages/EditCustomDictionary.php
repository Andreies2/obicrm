<?php
namespace Modules\Studio\Filament\Resources\CustomDictionaryResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Studio\Filament\Resources\CustomDictionaryResource;
class EditCustomDictionary extends EditRecord { protected static string $resource = CustomDictionaryResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}