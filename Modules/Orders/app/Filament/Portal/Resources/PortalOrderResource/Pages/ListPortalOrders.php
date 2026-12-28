<?php
namespace Modules\Orders\Filament\Portal\Resources\PortalOrderResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Orders\Filament\Portal\Resources\PortalOrderResource;
class ListPortalOrders extends ListRecords { protected static string $resource = PortalOrderResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()->label('Подать заявку')]; } }
