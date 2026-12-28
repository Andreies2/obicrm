<?php
namespace Modules\Orders\Filament\Resources\UserServiceBonusResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Orders\Filament\Resources\UserServiceBonusResource;
class ListUserServiceBonuses extends ListRecords { protected static string $resource = UserServiceBonusResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
