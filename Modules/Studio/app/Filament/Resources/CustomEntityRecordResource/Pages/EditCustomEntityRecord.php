<?php
namespace Modules\Studio\Filament\Resources\CustomEntityRecordResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Studio\Filament\Resources\CustomEntityRecordResource;
class EditCustomEntityRecord extends EditRecord { protected static string $resource = CustomEntityRecordResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}