<?php
namespace Modules\Studio\Filament\Resources\CustomEntityResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Studio\Filament\Resources\CustomEntityResource;
class EditCustomEntity extends EditRecord { protected static string $resource = CustomEntityResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}