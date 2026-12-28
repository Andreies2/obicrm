<?php
namespace Modules\Billing\Filament\Resources\VehicleSubscriptionResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Billing\Filament\Resources\VehicleSubscriptionResource;
class ListVehicleSubscriptions extends ListRecords { protected static string $resource = VehicleSubscriptionResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
