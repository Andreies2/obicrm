<?php
namespace Modules\Analytics\Filament\Resources\DashboardWidgetResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Analytics\Filament\Resources\DashboardWidgetResource;
class ListDashboardWidgets extends ListRecords { protected static string $resource = DashboardWidgetResource::class; protected function getHeaderActions(): array { return [Actions\CreateAction::make()]; } }
