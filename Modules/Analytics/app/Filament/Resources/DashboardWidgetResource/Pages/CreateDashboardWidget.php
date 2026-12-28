<?php
namespace Modules\Analytics\Filament\Resources\DashboardWidgetResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Analytics\Filament\Resources\DashboardWidgetResource;
class CreateDashboardWidget extends CreateRecord { protected static string $resource = DashboardWidgetResource::class; protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
