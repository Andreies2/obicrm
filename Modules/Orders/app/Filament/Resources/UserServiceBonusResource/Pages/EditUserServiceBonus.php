<?php
namespace Modules\Orders\Filament\Resources\UserServiceBonusResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Orders\Filament\Resources\UserServiceBonusResource;
class EditUserServiceBonus extends EditRecord { protected static string $resource = UserServiceBonusResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}