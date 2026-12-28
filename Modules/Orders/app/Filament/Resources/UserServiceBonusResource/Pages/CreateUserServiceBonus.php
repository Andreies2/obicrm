<?php
namespace Modules\Orders\Filament\Resources\UserServiceBonusResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Orders\Filament\Resources\UserServiceBonusResource;
class CreateUserServiceBonus extends CreateRecord { protected static string $resource = UserServiceBonusResource::class; 
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}